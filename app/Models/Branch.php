<?php

namespace App\Models;

use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'slug', 'address', 'maps_query', 'whatsapp', 'instagram', 'image', 'is_active',
    'down_payment_amount', 'bank_name', 'bank_account_number', 'bank_account_name',
])]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'down_payment_amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Branch $branch): void {
            $branch->slug = filled($branch->slug) ? $branch->slug : static::uniqueSlug($branch->name);
        });

        static::created(function (Branch $branch): void {
            $branch->createDefaultOperatingHours();
            $branch->offerAllActiveServices();
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'cabang';
        $slug = $base;
        $suffix = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * New branches start with a full week of default opening hours that the admin can adjust.
     */
    public function createDefaultOperatingHours(): void
    {
        foreach (array_keys(OperatingHour::DAY_NAMES) as $day) {
            $this->operatingHours()->firstOrCreate(['day_of_week' => $day], [
                'open_time' => $day === 0 ? '12:00' : '10:00',
                'close_time' => '21:00',
                'is_open' => true,
            ]);
        }
    }

    /**
     * New branches start by offering every active service at its base price; the admin can adjust this per service.
     */
    public function offerAllActiveServices(): void
    {
        $this->services()->syncWithoutDetaching(Service::query()->active()->pluck('id'));
    }

    /**
     * Down payment the customer transfers when booking: the branch amount, but never more than the total price.
     */
    public function downPaymentFor(int $totalPrice): int
    {
        return min($this->down_payment_amount, $totalPrice);
    }

    /**
     * @param  Builder<Branch>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return HasMany<Barber, $this>
     */
    public function barbers(): HasMany
    {
        return $this->hasMany(Barber::class);
    }

    /**
     * @return HasMany<OperatingHour, $this>
     */
    public function operatingHours(): HasMany
    {
        return $this->hasMany(OperatingHour::class);
    }

    /**
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withPivot('price')->withTimestamps();
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    public function getWhatsappNumberAttribute(): string
    {
        return $this->whatsapp ?: (string) config('barbershop.whatsapp');
    }

    public function getBankAccountLabelAttribute(): ?string
    {
        if (blank($this->bank_account_number)) {
            return null;
        }

        return trim($this->bank_name.' '.$this->bank_account_number).($this->bank_account_name ? ' a.n. '.$this->bank_account_name : '');
    }

    public function getMapsSearchQueryAttribute(): string
    {
        return $this->maps_query ?: $this->address;
    }
}
