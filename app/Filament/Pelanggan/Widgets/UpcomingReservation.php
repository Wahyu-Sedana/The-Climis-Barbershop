<?php

namespace App\Filament\Pelanggan\Widgets;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use App\Services\LoyaltyProgram;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UpcomingReservation extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $reservations = Reservation::query()->where('user_id', auth()->id());

        $upcoming = (clone $reservations)
            ->with('services', 'barber')
            ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Confirmed])
            ->whereDate('reservation_date', '>=', today())
            ->orderBy('reservation_date')
            ->orderBy('start_time')
            ->first();

        return [
            Stat::make('Reservasi Berikutnya', $upcoming
                    ? $upcoming->reservation_date->translatedFormat('d M Y').' '.substr($upcoming->start_time, 0, 5)
                    : 'Belum ada')
                ->description($upcoming
                    ? $upcoming->service_names.' bersama '.$upcoming->barber->name.' ('.$upcoming->status->getLabel().')'
                    : 'Yuk buat reservasi sekarang')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color($upcoming?->status->getColor() ?? 'gray'),
            $this->loyaltyStat(),
            Stat::make('Total Kunjungan', (clone $reservations)->where('status', ReservationStatus::Completed)->count())
                ->description('Reservasi yang sudah selesai')
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->color('success'),
        ];
    }

    protected function loyaltyStat(): Stat
    {
        /** @var User $customer */
        $customer = auth()->user();
        $loyalty = app(LoyaltyProgram::class);
        $balance = $loyalty->balance($customer);
        $rewardService = $loyalty->rewardService();
        $canRedeem = $rewardService && $loyalty->hasEnoughPoints($customer);

        $description = match (true) {
            $rewardService === null => 'Setiap reservasi selesai = 1 poin',
            $canRedeem => 'Bisa ditukar: '.$rewardService->name.' gratis. Aktifkan "Tukar poin" saat buat reservasi.',
            default => $loyalty->missingPoints($customer).' reservasi lagi untuk '.$rewardService->name.' gratis',
        };

        return Stat::make('Poin Saya', $balance.' / '.LoyaltyProgram::POINTS_PER_REWARD.' poin')
            ->description($description)
            ->descriptionIcon(Heroicon::OutlinedGift)
            ->color($canRedeem ? 'success' : 'warning');
    }
}
