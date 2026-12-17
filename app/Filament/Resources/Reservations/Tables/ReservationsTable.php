<?php

namespace App\Filament\Resources\Reservations\Tables;

use App\Enums\ReservationStatus;
use App\Filament\Actions\ReservationStatusActions;
use App\Filament\Forms\ReservationBookingFields;
use App\Models\Reservation;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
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
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->copyable()->weight('bold'),
                TextColumn::make('user.name')->label('Pelanggan')->searchable()->description(fn (Reservation $record): ?string => $record->user?->phone),
                TextColumn::make('branch.name')->label('Cabang')->sortable()->toggleable(),
                TextColumn::make('services.name')->label('Layanan')->listWithLineBreaks()
                    ->description(fn (Reservation $record): ?string => $record->isRewardRedemption() ? 'Tukar '.$record->points_used.' poin' : null),
                TextColumn::make('barber.name')->label('Kapster')->sortable(),
                TextColumn::make('reservation_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('start_time')
                    ->label('Jam')
                    ->formatStateUsing(fn (Reservation $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5))
                    ->sortable(),
                TextColumn::make('price')->label('Harga')->money('IDR', locale: 'id', decimalPlaces: 0)->sortable()
                    ->description(fn (Reservation $record): ?string => $record->down_payment > 0 ? 'DP '.ReservationBookingFields::rupiah($record->down_payment) : null),
                TextColumn::make('status')->label('Status')->badge()->sortable(),
                TextColumn::make('rating')->label('Rating')->placeholder('-')->sortable()->toggleable()
                    ->formatStateUsing(fn (int $state): string => $state.'/'.Reservation::MAX_RATING)
                    ->icon(Heroicon::Star)->iconColor('warning'),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(ReservationStatus::class),
                SelectFilter::make('branch')->label('Cabang')->relationship('branch', 'name'),
                SelectFilter::make('barber')->label('Kapster')->relationship('barber', 'name'),
                SelectFilter::make('services')->label('Layanan')->relationship('services', 'name'),
                Filter::make('reservation_date')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal'),
                        DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('reservation_date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('reservation_date', '<=', $date)))
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'Dari '.$data['from'];
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = 'Sampai '.$data['until'];
                        }

                        return $indicators;
                    }),
            ])
            ->recordActions([
                ReservationStatusActions::confirm(),
                ReservationStatusActions::complete(),
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    ReservationStatusActions::cancel(),
                ]),
            ]);
    }
}
