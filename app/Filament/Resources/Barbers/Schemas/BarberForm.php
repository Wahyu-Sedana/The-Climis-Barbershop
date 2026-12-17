<?php

namespace App\Filament\Resources\Barbers\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BarberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('branch_id')
                    ->label('Cabang')
                    ->relationship('branch', 'name')
                    ->required()
                    ->native(false)
                    ->preload(),
                TextInput::make('name')
                    ->label('Nama Kapster')
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('No. HP')
                    ->tel()
                    ->maxLength(20),
                TextInput::make('specialty')
                    ->label('Keahlian')
                    ->placeholder('Contoh: Fade, Pompadour')
                    ->maxLength(255),
                Toggle::make('is_active')
                    ->label('Aktif menerima reservasi')
                    ->default(true)
                    ->inline(false),
                Textarea::make('bio')
                    ->label('Profil Singkat')
                    ->rows(3)
                    ->columnSpanFull(),
                FileUpload::make('photo')
                    ->label('Foto')
                    ->image()
                    ->avatar()
                    ->disk('public')
                    ->directory('barbers'),
            ]);
    }
}
