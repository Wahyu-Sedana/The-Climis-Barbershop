<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['branch_id', 'day_of_week', 'open_time', 'close_time', 'is_open'])]
class OperatingHour extends Model
{
    /**
     * Indonesian day names indexed by Carbon's day of week (0 = Sunday).
     *
     * @var array<int, string>
     */
    public const DAY_NAMES = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_open' => 'boolean',
        ];
    }

    public function getDayNameAttribute(): string
    {
        return self::DAY_NAMES[$this->day_of_week] ?? '-';
    }

    public static function forDate(int $branchId, CarbonInterface $date): ?self
    {
        return static::query()
            ->where('branch_id', $branchId)
            ->where('day_of_week', $date->dayOfWeek)
            ->first();
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
