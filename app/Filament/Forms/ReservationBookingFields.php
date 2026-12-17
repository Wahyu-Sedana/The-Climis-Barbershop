<?php

namespace App\Filament\Forms;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\OperatingHour;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use App\Services\LoyaltyProgram;
use App\Services\ReservationScheduler;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/**
 * Shared booking fields (branch, services, barber, date, time slot, points, down payment) used by the admin and customer panels.
 */
class ReservationBookingFields
{
    /**
     * @param  bool  $requiresDownPayment  Customers must upload a transfer proof; admins may optionally attach one.
     * @return array<int, Component>
     */
    public static function make(bool $requiresDownPayment = false): array
    {
        return [
            Select::make('branch_id')
                ->label('Cabang')
                ->options(fn (): array => Branch::query()->active()->orderBy('name')->pluck('name', 'id')->all())
                ->default(fn (): ?int => static::defaultBranchId())
                ->required()
                ->native(false)
                ->live()
                ->afterStateUpdated(function (Set $set): void {
                    $set('service_ids', []);
                    $set('barber_id', null);
                    $set('start_time', null);
                    $set('use_loyalty_reward', false);
                }),

            Select::make('service_ids')
                ->label('Layanan')
                ->helperText('Bisa pilih lebih dari satu, misalnya cukur + coloring.')
                ->multiple()
                ->options(fn (Get $get): array => static::serviceOptions($get('branch_id')))
                ->placeholder(fn (Get $get): string => blank($get('branch_id')) ? 'Pilih cabang terlebih dahulu' : 'Pilih layanan')
                ->required()
                ->native(false)
                ->live()
                ->afterStateUpdated(function (Get $get, Set $set): void {
                    $set('start_time', null);

                    $rewardService = static::redeemableReward($get);

                    if ($rewardService && ! in_array($rewardService->id, array_map('intval', $get('service_ids') ?? []), true)) {
                        $set('use_loyalty_reward', false);
                    }
                }),

            Select::make('barber_id')
                ->label('Kapster')
                ->options(fn (Get $get): array => Barber::query()->active()
                    ->where('branch_id', $get('branch_id'))
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(fn (Barber $barber): array => [
                        $barber->id => $barber->name.($barber->specialty ? ' - '.$barber->specialty : ''),
                    ])->all())
                ->placeholder(fn (Get $get): string => blank($get('branch_id')) ? 'Pilih cabang terlebih dahulu' : 'Pilih kapster')
                ->required()
                ->native(false)
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('start_time', null)),

            DatePicker::make('reservation_date')
                ->label('Tanggal')
                ->required()
                ->native(false)
                ->displayFormat('d F Y')
                ->minDate(today())
                ->maxDate(today()->addDays(ReservationScheduler::MAX_DAYS_AHEAD))
                ->disabledDates(fn (Get $get): array => static::closedDates($get('branch_id')))
                ->closeOnDateSelection()
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('start_time', null)),

            Toggle::make('use_loyalty_reward')
                ->label(fn (Get $get): string => 'Tukar '.LoyaltyProgram::POINTS_PER_REWARD.' poin: '.static::redeemableReward($get)?->name.' gratis')
                ->helperText(fn (Get $get): ?string => ($customer = static::customer($get))
                    ? 'Poin Anda: '.app(LoyaltyProgram::class)->balance($customer).'. Layanan hadiah otomatis ditambahkan ke pesanan.'
                    : null)
                ->live()
                ->columnSpanFull()
                ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && static::redeemableReward($get) !== null)
                ->afterStateUpdated(function (Get $get, Set $set, ?bool $state): void {
                    $rewardService = static::redeemableReward($get);
                    $serviceIds = array_map('intval', $get('service_ids') ?? []);

                    if ($state && $rewardService && ! in_array($rewardService->id, $serviceIds, true)) {
                        $set('service_ids', [...$serviceIds, $rewardService->id]);
                        $set('start_time', null);
                    }
                }),

            ToggleButtons::make('start_time')
                ->label('Jam Tersedia')
                ->options(fn (Get $get, ?Reservation $record): array => static::slotOptions($get, $record))
                ->inline()
                ->required()
                ->columnSpanFull()
                ->visible(fn (Get $get): bool => filled($get('service_ids')) && filled($get('barber_id')) && filled($get('reservation_date')))
                ->helperText(fn (Get $get, ?Reservation $record): ?string => static::slotOptions($get, $record) === []
                    ? 'Tidak ada jam tersedia pada tanggal ini. Silakan pilih tanggal atau kapster lain.'
                    : null),

            TextEntry::make('order_summary')
                ->label('Ringkasan Pesanan')
                ->state(fn (Get $get): ?string => static::orderSummary($get))
                ->visible(fn (Get $get): bool => filled($get('service_ids')))
                ->columnSpanFull(),

            TextEntry::make('down_payment_instructions')
                ->label('Pembayaran DP')
                ->state(fn (Get $get): ?string => static::downPaymentInstructions($get))
                ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && static::downPaymentAmount($get) > 0)
                ->color('warning')
                ->columnSpanFull(),

            FileUpload::make('payment_proof')
                ->label('Bukti Transfer DP')
                ->helperText($requiresDownPayment
                    ? 'Wajib diupload agar reservasi diproses. Format gambar, maksimal 2 MB.'
                    : 'Opsional untuk reservasi dari admin.')
                ->image()
                ->disk('local')
                ->directory('payment-proofs')
                ->visibility('private')
                ->maxSize(2048)
                ->required(fn (Get $get): bool => $requiresDownPayment && static::downPaymentAmount($get) > 0)
                ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && static::downPaymentAmount($get) > 0)
                ->columnSpanFull(),

            Textarea::make('notes')
                ->label('Catatan (opsional)')
                ->placeholder('Contoh: model rambut yang diinginkan')
                ->rows(3)
                ->maxLength(500)
                ->columnSpanFull(),
        ];
    }

    /**
     * Branch preselected from the `?cabang=` query string (landing page links), or the only active branch.
     */
    protected static function defaultBranchId(): ?int
    {
        $requested = request()->query('cabang');

        if (is_string($requested) && $requested !== '') {
            $branchId = Branch::query()->active()->where('slug', $requested)->value('id');

            if ($branchId) {
                return $branchId;
            }
        }

        $activeBranchIds = Branch::query()->active()->limit(2)->pluck('id');

        return $activeBranchIds->count() === 1 ? $activeBranchIds->first() : null;
    }

    /**
     * The customer the reservation is for: picked in the admin form, otherwise the signed-in customer.
     */
    protected static function customer(Get $get): ?User
    {
        if (filled($get('user_id'))) {
            return User::find($get('user_id'));
        }

        $user = auth()->user();

        return $user instanceof User && ! $user->isAdmin() ? $user : null;
    }

    /**
     * @return array<int, string>
     */
    protected static function serviceOptions(int|string|null $branchId): array
    {
        if (blank($branchId)) {
            return [];
        }

        return Service::query()->active()->availableAt($branchId)->orderBy('services.name')->get()
            ->mapWithKeys(fn (Service $service): array => [
                $service->id => $service->name.' ('.static::rupiah($service->branch_price).', '.$service->duration_minutes.' menit)',
            ])
            ->all();
    }

    /**
     * Selected services at the selected branch, in the order they were picked.
     *
     * @return Collection<int, Service>
     */
    protected static function selectedServices(Get $get): Collection
    {
        $serviceIds = array_map('intval', array_filter($get('service_ids') ?? [], 'filled'));

        if (blank($get('branch_id')) || $serviceIds === []) {
            return collect();
        }

        $services = Service::query()->active()->availableAt($get('branch_id'))->whereIn('services.id', $serviceIds)->get()->keyBy('id');

        return collect($serviceIds)->map(fn (int $id): ?Service => $services->get($id))->filter()->values();
    }

    protected static function redeemableReward(Get $get): ?Service
    {
        return app(LoyaltyProgram::class)->redeemableRewardAt(static::customer($get), $get('branch_id'));
    }

    protected static function totalPrice(Get $get): int
    {
        $rewardServiceId = $get('use_loyalty_reward') ? static::redeemableReward($get)?->id : null;

        return (int) static::selectedServices($get)
            ->sum(fn (Service $service): int => $service->id === $rewardServiceId ? 0 : $service->branch_price);
    }

    protected static function downPaymentAmount(Get $get): int
    {
        $branch = Branch::find($get('branch_id'));

        return $branch ? $branch->downPaymentFor(static::totalPrice($get)) : 0;
    }

    protected static function orderSummary(Get $get): ?string
    {
        $services = static::selectedServices($get);

        if ($services->isEmpty()) {
            return null;
        }

        return $services->pluck('name')->implode(' + ')
            .' | Durasi '.$services->sum('duration_minutes').' menit'
            .' | Total '.static::rupiah(static::totalPrice($get));
    }

    protected static function downPaymentInstructions(Get $get): ?string
    {
        $branch = Branch::find($get('branch_id'));
        $amount = static::downPaymentAmount($get);

        if (! $branch || $amount === 0) {
            return null;
        }

        return 'Transfer DP '.static::rupiah($amount)
            .($branch->bank_account_label ? ' ke '.$branch->bank_account_label : ' ke rekening cabang (hubungi WhatsApp cabang)')
            .', lalu upload bukti transfernya di bawah. Sisa '.static::rupiah(static::totalPrice($get) - $amount).' dibayar di tempat.';
    }

    /**
     * @return array<string, string>
     */
    protected static function slotOptions(Get $get, ?Reservation $record): array
    {
        $duration = (int) static::selectedServices($get)->sum('duration_minutes');
        $barber = Barber::find($get('barber_id'));
        $date = $get('reservation_date');

        if ($duration === 0 || ! $barber || blank($date)) {
            return [];
        }

        return app(ReservationScheduler::class)->availableSlots($barber, $duration, $date, $record?->id);
    }

    /**
     * Dates within the booking window on which the selected branch is closed.
     *
     * @return array<int, string>
     */
    protected static function closedDates(int|string|null $branchId): array
    {
        if (blank($branchId)) {
            return [];
        }

        $closedDays = OperatingHour::query()
            ->where('branch_id', $branchId)
            ->where('is_open', false)
            ->pluck('day_of_week')
            ->all();

        if ($closedDays === []) {
            return [];
        }

        return collect(range(0, ReservationScheduler::MAX_DAYS_AHEAD))
            ->map(fn (int $offset) => today()->addDays($offset))
            ->filter(fn ($date): bool => in_array($date->dayOfWeek, $closedDays, true))
            ->map(fn ($date): string => $date->toDateString())
            ->values()
            ->all();
    }

    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp '.Number::format((float) $amount, locale: 'id');
    }
}
