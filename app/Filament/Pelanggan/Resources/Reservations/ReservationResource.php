<?php

namespace App\Filament\Pelanggan\Resources\Reservations;

use App\Filament\Pelanggan\Resources\Reservations\Pages\CreateReservation;
use App\Filament\Pelanggan\Resources\Reservations\Pages\ListReservations;
use App\Filament\Pelanggan\Resources\Reservations\Pages\ViewReservation;
use App\Filament\Pelanggan\Resources\Reservations\Schemas\ReservationForm;
use App\Filament\Pelanggan\Resources\Reservations\Tables\ReservationsTable;
use App\Filament\Resources\Reservations\Schemas\ReservationInfolist;
use App\Models\Reservation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ReservationResource extends Resource
{
    protected static ?string $model = Reservation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $modelLabel = 'Reservasi';

    protected static ?string $pluralModelLabel = 'Reservasi Saya';

    protected static ?string $recordTitleAttribute = 'code';

    /**
     * Customers only ever see their own reservations.
     *
     * @return Builder<Reservation>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return ReservationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ReservationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReservationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReservations::route('/'),
            'create' => CreateReservation::route('/create'),
            'view' => ViewReservation::route('/{record}'),
        ];
    }
}
