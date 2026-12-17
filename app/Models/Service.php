<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'price', 'duration_minutes', 'image', 'is_active', 'is_loyalty_reward'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
            'is_loyalty_reward' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Service $service): void {
            if ($service->is_loyalty_reward) {
                static::query()->whereKeyNot($service->id)->where('is_loyalty_reward', true)->update(['is_loyalty_reward' => false]);
            }
        });
    }

    /**
     * The single service customers get for free after collecting enough points.
     */
    public static function loyaltyReward(): ?self
    {
        return static::query()->active()->where('is_loyalty_reward', true)->first();
    }

    /**
     * @param  Builder<Service>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Services offered at the branch, with the branch price available as `branch_price`.
     *
     * @param  Builder<Service>  $query
     */
    public function scopeAvailableAt(Builder $query, int|string|null $branchId): void
    {
        $query
            ->join('branch_service', 'branch_service.service_id', '=', 'services.id')
            ->where('branch_service.branch_id', $branchId)
            ->select('services.*')
            ->selectRaw('coalesce(branch_service.price, services.price) as branch_price');
    }

    /**
     * Price at the branch the service was loaded for (see `availableAt`), falling back to the base price.
     */
    public function getBranchPriceAttribute(?int $value): int
    {
        return (int) ($value ?? $this->price);
    }

    /**
     * @return HasMany<BranchService, $this>
     */
    public function branchServices(): HasMany
    {
        return $this->hasMany(BranchService::class);
    }

    /**
     * @return BelongsToMany<Branch, $this>
     */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class)->withPivot('price')->withTimestamps();
    }

    /**
     * @return HasMany<ReservationItem, $this>
     */
    public function reservationItems(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }
}
