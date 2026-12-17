<?php

namespace App\Filament\Widgets;

use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class ReservationsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Grafik Reservasi';

    protected ?string $description = 'Jumlah reservasi (tidak termasuk yang dibatalkan) per bulan.';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public ?string $filter = '6';

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        return [
            '3' => '3 bulan terakhir',
            '6' => '6 bulan terakhir',
            '12' => '12 bulan terakhir',
        ];
    }

    protected function getData(): array
    {
        $months = collect(range((int) $this->filter - 1, 0))
            ->map(fn (int $offset) => CarbonImmutable::now()->startOfMonth()->subMonths($offset));

        $counts = $months->map(fn (CarbonImmutable $month): int => Reservation::query()
            ->blocking()
            ->whereBetween('reservation_date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->count());

        return [
            'datasets' => [
                [
                    'label' => 'Reservasi',
                    'data' => $counts->all(),
                    'backgroundColor' => 'rgba(245, 158, 11, 0.6)',
                    'borderColor' => 'rgb(245, 158, 11)',
                ],
            ],
            'labels' => $months->map(fn (CarbonImmutable $month): string => $month->translatedFormat('M Y'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
