<?php

namespace App\Filament\Resources\Reservations\Pages;

use App\Filament\Actions\ReservationStatusActions;
use App\Filament\Resources\Reservations\ReservationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewReservation extends ViewRecord
{
    protected static string $resource = ReservationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ReservationStatusActions::confirm(),
            ReservationStatusActions::complete(),
            ReservationStatusActions::cancel(),
            EditAction::make(),
        ];
    }
}
