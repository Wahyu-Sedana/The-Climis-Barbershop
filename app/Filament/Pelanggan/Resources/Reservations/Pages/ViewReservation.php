<?php

namespace App\Filament\Pelanggan\Resources\Reservations\Pages;

use App\Filament\Actions\ReservationStatusActions;
use App\Filament\Pelanggan\Resources\Reservations\ReservationResource;
use Filament\Resources\Pages\ViewRecord;

class ViewReservation extends ViewRecord
{
    protected static string $resource = ReservationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ReservationStatusActions::review(),
            ReservationStatusActions::cancel(forCustomer: true),
        ];
    }
}
