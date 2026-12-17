<?php

namespace App\Filament\Resources\Reservations\Schemas;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Filament\Forms\ReservationBookingFields;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReservationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Pelanggan')
                    ->schema([
                        Select::make('user_id')
                            ->label('Pelanggan')
                            ->relationship('user', 'name', fn ($query) => $query->where('role', UserRole::Customer))
                            ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->name.' ('.($record->phone ?? $record->email).')')
                            ->searchable(['name', 'email', 'phone'])
                            ->preload()
                            ->required()
                            ->live()
                            ->createOptionForm([
                                TextInput::make('name')->label('Nama')->required()->maxLength(255),
                                TextInput::make('phone')->label('No. HP')->tel()->required()->maxLength(20),
                                TextInput::make('email')->label('Email')->email()->required()->unique('users', 'email'),
                            ])
                            ->createOptionUsing(fn (array $data): int => User::create([
                                ...$data,
                                'role' => UserRole::Customer,
                                'password' => str()->random(16),
                            ])->getKey()),
                        Select::make('status')
                            ->label('Status')
                            ->options(ReservationStatus::class)
                            ->default(ReservationStatus::Confirmed)
                            ->required()
                            ->native(false),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Detail Reservasi')
                    ->schema(ReservationBookingFields::make())
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }
}
