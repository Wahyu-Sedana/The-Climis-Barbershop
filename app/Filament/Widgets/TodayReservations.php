<?php

namespace App\Filament\Widgets;

use App\Filament\Actions\ReservationStatusActions;
use App\Models\Reservation;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TodayReservations extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Jadwal Reservasi Hari Ini';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Reservation::query()
                ->with(['user', 'services', 'barber'])
                ->blocking()
                ->whereDate('reservation_date', today())
                ->orderBy('start_time'))
            ->paginated(false)
            ->emptyStateHeading('Tidak ada reservasi hari ini')
            ->columns([
                TextColumn::make('start_time')->label('Jam')
                    ->formatStateUsing(fn (Reservation $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5)),
                TextColumn::make('code')->label('Kode'),
                TextColumn::make('user.name')->label('Pelanggan')->description(fn (Reservation $record): ?string => $record->user?->phone),
                TextColumn::make('services.name')->label('Layanan')->listWithLineBreaks(),
                TextColumn::make('barber.name')->label('Kapster'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                ReservationStatusActions::confirm(),
                ReservationStatusActions::complete(),
            ]);
    }
}
