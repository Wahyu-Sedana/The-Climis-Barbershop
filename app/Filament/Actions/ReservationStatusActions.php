<?php

namespace App\Filament\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;

/**
 * Status transition actions for reservations.
 */
class ReservationStatusActions
{
    public static function confirm(): Action
    {
        return Action::make('confirm')
            ->label('Konfirmasi')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('info')
            ->requiresConfirmation()
            ->modalHeading('Konfirmasi reservasi?')
            ->modalDescription(fn (Reservation $record): string => $record->down_payment > 0
                ? 'Pastikan bukti transfer DP sebesar Rp '.number_format($record->down_payment, 0, ',', '.').' sudah masuk ke rekening cabang. Jika tidak valid, batalkan reservasi.'
                : 'Reservasi ini tidak memakai DP.')
            ->visible(fn (Reservation $record): bool => $record->status === ReservationStatus::Pending)
            ->action(function (Reservation $record): void {
                $record->update([
                    'status' => ReservationStatus::Confirmed,
                    'confirmed_at' => now(),
                ]);
            })
            ->successNotificationTitle('Reservasi dikonfirmasi');
    }

    public static function complete(): Action
    {
        return Action::make('complete')
            ->label('Selesai')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Tandai reservasi selesai?')
            ->visible(fn (Reservation $record): bool => $record->status === ReservationStatus::Confirmed)
            ->action(function (Reservation $record): void {
                $record->update([
                    'status' => ReservationStatus::Completed,
                    'completed_at' => now(),
                ]);
            })
            ->successNotificationTitle('Reservasi ditandai selesai');
    }

    public static function cancel(bool $forCustomer = false): Action
    {
        return Action::make('cancel')
            ->label('Batalkan')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Batalkan reservasi?')
            ->schema([
                Textarea::make('cancellation_reason')
                    ->label('Alasan pembatalan')
                    ->required()
                    ->maxLength(500),
            ])
            ->visible(fn (Reservation $record): bool => $forCustomer
                ? $record->canBeCancelledByCustomer()
                : in_array($record->status, [ReservationStatus::Pending, ReservationStatus::Confirmed], true))
            ->action(function (Reservation $record, array $data): void {
                $record->update([
                    'status' => ReservationStatus::Cancelled,
                    'cancellation_reason' => $data['cancellation_reason'],
                    'cancelled_at' => now(),
                ]);
            })
            ->successNotificationTitle('Reservasi dibatalkan');
    }

    /**
     * Customer rates a completed reservation (once).
     */
    public static function review(): Action
    {
        return Action::make('review')
            ->label('Beri Rating')
            ->icon(Heroicon::OutlinedStar)
            ->color('warning')
            ->modalHeading('Bagaimana layanan kami?')
            ->modalDescription(fn (Reservation $record): string => $record->service_names.' bersama '.$record->barber?->name)
            ->modalSubmitActionLabel('Kirim Rating')
            ->schema([
                ToggleButtons::make('rating')
                    ->label('Rating')
                    ->options(collect(range(1, Reservation::MAX_RATING))->mapWithKeys(fn (int $star): array => [$star => $star.' bintang'])->all())
                    ->icons(array_fill_keys(range(1, Reservation::MAX_RATING), Heroicon::Star))
                    ->colors(array_fill_keys(range(1, Reservation::MAX_RATING), 'warning'))
                    ->inline()
                    ->required(),
                Textarea::make('review')
                    ->label('Ulasan (opsional)')
                    ->placeholder('Ceritakan pengalaman Anda')
                    ->rows(3)
                    ->maxLength(1000),
            ])
            ->visible(fn (Reservation $record): bool => $record->user_id === auth()->id() && $record->canBeReviewed())
            ->action(function (Reservation $record, array $data): void {
                $record->update([
                    'rating' => (int) $data['rating'],
                    'review' => $data['review'] ?? null,
                    'reviewed_at' => now(),
                ]);
            })
            ->successNotificationTitle('Terima kasih atas rating Anda!');
    }
}
