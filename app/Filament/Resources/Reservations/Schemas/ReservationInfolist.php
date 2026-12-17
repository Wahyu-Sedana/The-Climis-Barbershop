<?php

namespace App\Filament\Resources\Reservations\Schemas;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\ReservationItem;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReservationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Reservasi')
                    ->schema([
                        TextEntry::make('code')->label('Kode Reservasi')->copyable()->weight('bold'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('created_at')->label('Dibuat')->dateTime('d M Y H:i'),
                        TextEntry::make('branch.name')->label('Cabang'),
                        TextEntry::make('barber.name')->label('Kapster'),
                        TextEntry::make('reservation_date')->label('Tanggal')->date('l, d F Y'),
                        TextEntry::make('time_range')
                            ->label('Jam')
                            ->state(fn (Reservation $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5)),
                        TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpan(2),
                        TextEntry::make('cancellation_reason')
                            ->label('Alasan Pembatalan')
                            ->visible(fn (Reservation $record): bool => $record->status === ReservationStatus::Cancelled)
                            ->columnSpanFull(),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Layanan & Pembayaran')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('Layanan')
                            ->schema([
                                TextEntry::make('service.name')->label('Layanan')
                                    ->helperText(fn (ReservationItem $record): ?string => $record->is_loyalty_reward ? 'Gratis, tukar poin' : null),
                                TextEntry::make('duration_minutes')->label('Durasi')->suffix(' menit'),
                                TextEntry::make('price')->label('Harga')->money('IDR', locale: 'id', decimalPlaces: 0),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                        TextEntry::make('price')->label('Total Harga')->money('IDR', locale: 'id', decimalPlaces: 0)->weight('bold')
                            ->helperText(fn (Reservation $record): ?string => $record->isRewardRedemption() ? 'Termasuk tukar '.$record->points_used.' poin' : null),
                        TextEntry::make('down_payment')->label('DP Dibayar')->money('IDR', locale: 'id', decimalPlaces: 0),
                        TextEntry::make('remaining_payment')->label('Sisa Bayar di Tempat')->money('IDR', locale: 'id', decimalPlaces: 0),
                        ImageEntry::make('payment_proof')
                            ->label('Bukti Transfer DP')
                            ->disk('local')
                            ->visibility('private')
                            ->imageHeight(240)
                            ->visible(fn (Reservation $record): bool => filled($record->payment_proof))
                            ->columnSpanFull(),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),

                Section::make('Rating & Ulasan')
                    ->schema([
                        TextEntry::make('rating')->label('Rating')
                            ->formatStateUsing(fn (int $state): string => $state.' / '.Reservation::MAX_RATING.' bintang')
                            ->badge()
                            ->color('warning'),
                        TextEntry::make('reviewed_at')->label('Dikirim')->dateTime('d M Y H:i'),
                        TextEntry::make('review')->label('Ulasan')->placeholder('-')->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->visible(fn (Reservation $record): bool => $record->rating !== null),

                Section::make('Pelanggan')
                    ->schema([
                        TextEntry::make('user.name')->label('Nama'),
                        TextEntry::make('user.phone')->label('No. HP')->placeholder('-'),
                        TextEntry::make('user.email')->label('Email'),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin()),
            ]);
    }
}
