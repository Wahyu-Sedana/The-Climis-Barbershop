<?php

namespace App\Filament\Widgets;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Filament\Forms\ReservationBookingFields;
use App\Models\Reservation;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReservationStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $todayCount = Reservation::query()->blocking()->whereDate('reservation_date', today())->count();
        $pendingCount = Reservation::query()->where('status', ReservationStatus::Pending)->count();
        $monthlyRevenue = Reservation::query()
            ->where('status', ReservationStatus::Completed)
            ->whereBetween('reservation_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('price');
        $customerCount = User::query()->where('role', UserRole::Customer)->count();

        return [
            Stat::make('Reservasi Hari Ini', $todayCount)
                ->description(today()->translatedFormat('l, d F Y'))
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('primary'),
            Stat::make('Menunggu Konfirmasi', $pendingCount)
                ->description('Perlu ditindaklanjuti')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('warning'),
            Stat::make('Pendapatan Bulan Ini', ReservationBookingFields::rupiah($monthlyRevenue))
                ->description('Dari reservasi selesai')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('Total Pelanggan', $customerCount)
                ->description('Pelanggan terdaftar')
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('info'),
        ];
    }
}
