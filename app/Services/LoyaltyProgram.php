<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Loyalty points: every completed paid reservation earns one point, no matter which or how many services were booked.
 * Every 5 points can be exchanged for the one reward service the admin picked.
 *
 * Balances are derived from reservations, so status changes (completing, cancelling) are reflected automatically
 * and a cancelled free reservation gives its points back.
 */
class LoyaltyProgram
{
    /**
     * Points earned for each completed paid reservation.
     */
    public const POINTS_PER_VISIT = 1;

    /**
     * Points needed for one free reward service.
     */
    public const POINTS_PER_REWARD = 5;

    public function earnedPoints(User $customer): int
    {
        return static::earningReservations($customer->reservations()->getQuery())->count() * self::POINTS_PER_VISIT;
    }

    public function spentPoints(User $customer): int
    {
        return (int) static::spendingReservations($customer->reservations()->getQuery())->sum('points_used');
    }

    public function balance(User $customer): int
    {
        return max(0, $this->earnedPoints($customer) - $this->spentPoints($customer));
    }

    public function hasEnoughPoints(User $customer): bool
    {
        return $this->balance($customer) >= self::POINTS_PER_REWARD;
    }

    /**
     * Points still needed before the next reward can be redeemed (0 when it already can).
     */
    public function missingPoints(User $customer): int
    {
        return max(0, self::POINTS_PER_REWARD - $this->balance($customer));
    }

    public function rewardService(): ?Service
    {
        return Service::loyaltyReward();
    }

    /**
     * The reward service when the customer has enough points and the branch offers it.
     */
    public function redeemableRewardAt(?User $customer, int|string|null $branchId): ?Service
    {
        if (! $customer || blank($branchId) || ! $this->hasEnoughPoints($customer)) {
            return null;
        }

        return Service::query()->active()->availableAt($branchId)->where('is_loyalty_reward', true)->first();
    }

    /**
     * @throws ValidationException
     */
    public function ensureCanRedeem(User $customer, ?Service $rewardService): void
    {
        if (! $rewardService) {
            throw ValidationException::withMessages(['data.use_loyalty_reward' => 'Layanan hadiah poin tidak tersedia di cabang ini.']);
        }

        if (! $this->hasEnoughPoints($customer)) {
            throw ValidationException::withMessages(['data.use_loyalty_reward' => 'Poin Anda belum cukup. Dibutuhkan '.self::POINTS_PER_REWARD.' poin.']);
        }
    }

    /**
     * Add `earned_points` and `spent_points` columns to a user query (for admin tables).
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public static function withPointTotals(Builder $query): Builder
    {
        return $query
            ->withCount(['reservations as earned_points' => fn (Builder $reservations) => static::earningReservations($reservations)])
            ->withSum(['reservations as spent_points' => fn (Builder $reservations) => static::spendingReservations($reservations)], 'points_used');
    }

    /**
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    protected static function earningReservations(Builder $query): Builder
    {
        return $query->where('status', ReservationStatus::Completed)->where('points_used', 0);
    }

    /**
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    protected static function spendingReservations(Builder $query): Builder
    {
        return $query->where('status', '!=', ReservationStatus::Cancelled)->where('points_used', '>', 0);
    }
}
