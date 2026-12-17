<?php

namespace App\Filament\Resources\Reservations\Pages;

use App\Enums\ReservationStatus;
use App\Filament\Resources\Reservations\ReservationResource;
use App\Models\Reservation;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListReservations extends ListRecords
{
    protected static string $resource = ReservationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Reservasi Baru'),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make('Semua'),
            'today' => Tab::make('Hari Ini')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereDate('reservation_date', today()))
                ->badge(Reservation::query()->whereDate('reservation_date', today())->count()),
        ];

        foreach (ReservationStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status))
                ->badge(Reservation::query()->where('status', $status)->count())
                ->badgeColor($status->getColor());
        }

        return $tabs;
    }
}
