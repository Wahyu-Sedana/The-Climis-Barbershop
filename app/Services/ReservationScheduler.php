<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Models\Barber;
use App\Models\OperatingHour;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationScheduler
{
    /**
     * Interval between selectable start times, in minutes.
     */
    public const SLOT_INTERVAL_MINUTES = 30;

    /**
     * How many days ahead a customer may book.
     */
    public const MAX_DAYS_AHEAD = 30;

    /**
     * Available start times for a barber on a given date, for a booking that takes the given number of minutes.
     *
     * @return array<string, string> start time (H:i) => label "H:i - H:i"
     */
    public function availableSlots(Barber $barber, int $durationMinutes, string $date, ?int $ignoreReservationId = null): array
    {
        $day = CarbonImmutable::parse($date)->startOfDay();
        $operatingHour = OperatingHour::forDate($barber->branch_id, $day);

        if (! $operatingHour?->is_open || $day->isBefore(today()) || $durationMinutes <= 0) {
            return [];
        }

        $opensAt = $day->setTimeFromTimeString($operatingHour->open_time);
        $closesAt = $day->setTimeFromTimeString($operatingHour->close_time);

        $bookedRanges = Reservation::query()
            ->blocking()
            ->where('barber_id', $barber->id)
            ->whereDate('reservation_date', $day)
            ->when($ignoreReservationId, fn ($query) => $query->whereKeyNot($ignoreReservationId))
            ->get(['start_time', 'end_time'])
            ->map(fn (Reservation $reservation): array => [
                $day->setTimeFromTimeString($reservation->start_time),
                $day->setTimeFromTimeString($reservation->end_time),
            ]);

        $slots = [];

        for ($start = $opensAt; $start->addMinutes($durationMinutes)->lte($closesAt); $start = $start->addMinutes(self::SLOT_INTERVAL_MINUTES)) {
            $end = $start->addMinutes($durationMinutes);

            if ($start->isPast()) {
                continue;
            }

            $overlaps = $bookedRanges->contains(
                fn (array $range): bool => $start->lt($range[1]) && $end->gt($range[0])
            );

            if (! $overlaps) {
                $slots[$start->format('H:i')] = $start->format('H:i').' - '.$end->format('H:i');
            }
        }

        return $slots;
    }

    /**
     * Active services offered at the branch, keyed by id, with their branch price loaded as `branch_price`.
     *
     * @param  array<int, int|string>  $serviceIds
     * @return Collection<int, Service>
     *
     * @throws ValidationException
     */
    public function servicesAt(int|string $branchId, array $serviceIds): Collection
    {
        $serviceIds = array_values(array_unique(array_map('intval', array_filter($serviceIds, 'filled'))));

        if ($serviceIds === []) {
            throw ValidationException::withMessages(['data.service_ids' => 'Pilih minimal satu layanan.']);
        }

        $services = Service::query()->active()->availableAt($branchId)->whereIn('services.id', $serviceIds)->get()->keyBy('id');

        if ($services->count() !== count($serviceIds)) {
            throw ValidationException::withMessages(['data.service_ids' => 'Ada layanan yang tidak tersedia di cabang ini.']);
        }

        // Keep the order the customer picked the services in.
        return new Collection(array_map(fn (int $id): Service => $services[$id], $serviceIds));
    }

    /**
     * Create a reservation for one or more services after re-checking availability inside a lock.
     *
     * When `use_loyalty_reward` is set, the reward service is free and its points are spent.
     * When a down payment is required, a transfer proof must be attached.
     *
     * @param  array{service_ids: array<int, int|string>, barber_id: int|string, reservation_date: string, start_time: string, notes?: string|null, status?: ReservationStatus|string|null, use_loyalty_reward?: bool|null, payment_proof?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function book(User $customer, array $data, bool $requiresDownPayment = false): Reservation
    {
        return DB::transaction(function () use ($customer, $data, $requiresDownPayment): Reservation {
            $barber = Barber::query()->active()->with('branch')->lockForUpdate()->findOrFail($data['barber_id']);
            $services = $this->servicesAt($barber->branch_id, $data['service_ids'] ?? []);
            $duration = (int) $services->sum('duration_minutes');
            $rewardServiceId = null;

            $this->ensureSlotIsAvailable($barber, $duration, $data['reservation_date'], $data['start_time']);

            if ($data['use_loyalty_reward'] ?? false) {
                User::query()->whereKey($customer->id)->lockForUpdate()->first();
                $loyalty = app(LoyaltyProgram::class);
                $rewardService = $services->firstWhere('is_loyalty_reward', true);

                $loyalty->ensureCanRedeem($customer, $rewardService);
                $rewardServiceId = $rewardService->id;
            }

            $totalPrice = (int) $services->sum(fn (Service $service): int => $service->id === $rewardServiceId ? 0 : $service->branch_price);
            $paymentProof = $data['payment_proof'] ?? null;
            $downPayment = $requiresDownPayment || filled($paymentProof) ? $barber->branch->downPaymentFor($totalPrice) : 0;

            if ($requiresDownPayment && $downPayment > 0 && blank($paymentProof)) {
                throw ValidationException::withMessages(['data.payment_proof' => 'Upload bukti transfer DP terlebih dahulu.']);
            }

            $start = CarbonImmutable::parse($data['reservation_date'].' '.$data['start_time']);

            $reservation = Reservation::create([
                'user_id' => $customer->id,
                'branch_id' => $barber->branch_id,
                'barber_id' => $barber->id,
                'reservation_date' => $start->toDateString(),
                'start_time' => $start->format('H:i:s'),
                'end_time' => $start->addMinutes($duration)->format('H:i:s'),
                'price' => $totalPrice,
                'down_payment' => $downPayment,
                'payment_proof' => $downPayment > 0 ? $paymentProof : null,
                'points_used' => $rewardServiceId ? LoyaltyProgram::POINTS_PER_REWARD : 0,
                'status' => $data['status'] ?? ReservationStatus::Pending,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->storeItems($reservation, $services, $rewardServiceId);

            return $reservation;
        });
    }

    /**
     * Change the services, barber or time of an existing reservation (admin edit).
     *
     * @param  array{service_ids: array<int, int|string>, barber_id: int|string, reservation_date: string, start_time: string, notes?: string|null, status?: ReservationStatus|string|null, user_id?: int|string|null}  $data
     *
     * @throws ValidationException
     */
    public function reschedule(Reservation $reservation, array $data): Reservation
    {
        return DB::transaction(function () use ($reservation, $data): Reservation {
            $barber = Barber::query()->lockForUpdate()->findOrFail($data['barber_id']);
            $services = $this->servicesAt($barber->branch_id, $data['service_ids'] ?? []);
            $duration = (int) $services->sum('duration_minutes');
            $start = CarbonImmutable::parse($data['reservation_date'].' '.$data['start_time']);
            $rewardServiceId = $reservation->items()->where('is_loyalty_reward', true)->value('service_id');

            if ($rewardServiceId && ! $services->contains('id', $rewardServiceId)) {
                throw ValidationException::withMessages([
                    'data.service_ids' => 'Reservasi ini memakai tukar poin, layanan hadiahnya tidak bisa dihapus.',
                ]);
            }

            $currentServiceIds = $reservation->items()->orderBy('id')->pluck('service_id')->all();
            $itemsChanged = $currentServiceIds !== $services->modelKeys() || $reservation->branch_id !== $barber->branch_id;

            $scheduleChanged = $itemsChanged
                || $reservation->barber_id !== $barber->id
                || $reservation->reservation_date->toDateString() !== $start->toDateString()
                || substr($reservation->start_time, 0, 5) !== $start->format('H:i');

            if ($scheduleChanged) {
                $this->ensureSlotIsAvailable($barber, $duration, $start->toDateString(), $start->format('H:i'), $reservation->id);
            }

            $reservation->update([
                ...collect($data)->only(['user_id', 'status', 'notes'])->all(),
                'branch_id' => $barber->branch_id,
                'barber_id' => $barber->id,
                'reservation_date' => $start->toDateString(),
                'start_time' => $start->format('H:i:s'),
                'end_time' => $start->addMinutes($duration)->format('H:i:s'),
            ]);

            if ($itemsChanged) {
                $reservation->items()->delete();
                $this->storeItems($reservation, $services, $rewardServiceId);
                $reservation->update([
                    'price' => (int) $services->sum(fn (Service $service): int => $service->id === $rewardServiceId ? 0 : $service->branch_price),
                ]);
            }

            return $reservation;
        });
    }

    /**
     * @throws ValidationException
     */
    public function ensureSlotIsAvailable(Barber $barber, int $durationMinutes, string $date, string $startTime, ?int $ignoreReservationId = null): void
    {
        $day = CarbonImmutable::parse($date);

        if ($day->isAfter(today()->addDays(self::MAX_DAYS_AHEAD))) {
            throw ValidationException::withMessages([
                'data.reservation_date' => 'Reservasi maksimal '.self::MAX_DAYS_AHEAD.' hari ke depan.',
            ]);
        }

        $slots = $this->availableSlots($barber, $durationMinutes, $date, $ignoreReservationId);

        if (! array_key_exists(substr($startTime, 0, 5), $slots)) {
            throw ValidationException::withMessages([
                'data.start_time' => 'Jam yang dipilih sudah tidak tersedia. Silakan pilih jam lain.',
            ]);
        }
    }

    /**
     * @param  Collection<int, Service>  $services
     */
    protected function storeItems(Reservation $reservation, Collection $services, ?int $rewardServiceId): void
    {
        foreach ($services as $service) {
            $reservation->items()->create([
                'service_id' => $service->id,
                'price' => $service->id === $rewardServiceId ? 0 : $service->branch_price,
                'duration_minutes' => $service->duration_minutes,
                'is_loyalty_reward' => $service->id === $rewardServiceId,
            ]);
        }
    }
}
