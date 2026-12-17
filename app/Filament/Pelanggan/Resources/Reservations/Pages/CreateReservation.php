<?php

namespace App\Filament\Pelanggan\Resources\Reservations\Pages;

use App\Filament\Pelanggan\Resources\Reservations\ReservationResource;
use App\Services\ReservationScheduler;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateReservation extends CreateRecord
{
    protected static string $resource = ReservationResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        unset($data['status']);

        return app(ReservationScheduler::class)->book(auth()->user(), $data, requiresDownPayment: true);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Reservasi berhasil dibuat. Admin akan mengecek bukti DP lalu mengonfirmasi reservasi Anda.';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
