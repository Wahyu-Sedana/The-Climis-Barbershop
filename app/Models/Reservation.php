<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'code', 'user_id', 'branch_id', 'barber_id', 'reservation_date', 'start_time', 'end_time',
    'price', 'down_payment', 'payment_proof', 'points_used', 'status', 'notes', 'cancellation_reason',
    'rating', 'review', 'confirmed_at', 'completed_at', 'cancelled_at', 'reviewed_at',
])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    /**
     * Highest score of the 1-5 star rating.
     */
    public const MAX_RATING = 5;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reservation_date' => 'date',
            'price' => 'integer',
            'down_payment' => 'integer',
            'points_used' => 'integer',
            'rating' => 'integer',
            'status' => ReservationStatus::class,
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Reservation $reservation): void {
            $reservation->code ??= static::generateCode();
            $reservation->status ??= ReservationStatus::Pending;
            $reservation->branch_id ??= Barber::query()->whereKey($reservation->barber_id)->value('branch_id');
        });
    }

    public static function generateCode(): string
    {
        do {
            $code = 'CLM-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return HasMany<ReservationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    /**
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'reservation_items')
            ->withPivot(['price', 'duration_minutes', 'is_loyalty_reward'])
            ->withTimestamps();
    }

    /**
     * @return BelongsTo<Barber, $this>
     */
    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function isRewardRedemption(): bool
    {
        return $this->points_used > 0;
    }

    /**
     * @param  Builder<Reservation>  $query
     */
    public function scopeBlocking(Builder $query): void
    {
        $query->whereIn('status', ReservationStatus::blocking());
    }

    public function canBeCancelledByCustomer(): bool
    {
        return in_array($this->status, [ReservationStatus::Pending, ReservationStatus::Confirmed], true)
            && $this->reservation_date->copy()->setTimeFromTimeString($this->start_time)->isFuture();
    }

    public function canBeReviewed(): bool
    {
        return $this->status === ReservationStatus::Completed && $this->rating === null;
    }

    /**
     * Amount still to be paid at the barbershop after the down payment.
     */
    public function getRemainingPaymentAttribute(): int
    {
        return max(0, $this->price - $this->down_payment);
    }

    /**
     * Booked services joined for display, e.g. "Haircut Reguler + Hair Coloring".
     */
    public function getServiceNamesAttribute(): string
    {
        return $this->services->pluck('name')->implode(' + ') ?: '-';
    }

    public function getScheduleLabelAttribute(): string
    {
        return $this->reservation_date->translatedFormat('l, d F Y').' | '
            .substr($this->start_time, 0, 5).' - '.substr($this->end_time, 0, 5);
    }
}
