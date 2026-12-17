<?php

namespace App\Filament\Pelanggan\Resources\Reservations\Schemas;

use App\Filament\Forms\ReservationBookingFields;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReservationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Buat Reservasi')
                    ->description('Pilih satu atau beberapa layanan, kapster, dan tanggal. Jam yang tampil adalah jam yang masih kosong. Reservasi diproses setelah DP ditransfer.')
                    ->schema(ReservationBookingFields::make(requiresDownPayment: true))
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }
}
