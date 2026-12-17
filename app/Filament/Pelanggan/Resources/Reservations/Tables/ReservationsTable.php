<?php

namespace App\Filament\Pelanggan\Resources\Reservations\Tables;

use App\Enums\ReservationStatus;
use App\Filament\Actions\ReservationStatusActions;
use App\Models\Reservation;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReservationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('services'))
            ->defaultSort('reservation_date', 'desc')
            ->emptyStateHeading('Belum ada reservasi')
            ->emptyStateDescription('Klik tombol "Reservasi Baru" untuk memesan jadwal cukur.')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->copyable()->weight('bold'),
                TextColumn::make('branch.name')->label('Cabang'),
                TextColumn::make('services.name')->label('Layanan')->listWithLineBreaks(),
                TextColumn::make('barber.name')->label('Kapster'),
                TextColumn::make('reservation_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('start_time')
                    ->label('Jam')
                    ->formatStateUsing(fn (Reservation $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5)),
                TextColumn::make('price')->label('Harga')->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->description(fn (Reservation $record): ?string => $record->isRewardRedemption() ? 'Tukar '.$record->points_used.' poin' : null),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('rating')->label('Rating')->placeholder('-')
                    ->formatStateUsing(fn (int $state): string => $state.'/'.Reservation::MAX_RATING)
                    ->icon(Heroicon::Star)->iconColor('warning'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(ReservationStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                ReservationStatusActions::review(),
                ReservationStatusActions::cancel(forCustomer: true),
            ]);
    }
}
