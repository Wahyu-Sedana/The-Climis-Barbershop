<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Pelanggan')
                    ->required()
                    ->maxLength(255),
                TextInput::make('subtitle')
                    ->label('Keterangan')
                    ->placeholder('Contoh: Mahasiswa, Pelanggan sejak 2024')
                    ->maxLength(255),
                Select::make('rating')
                    ->label('Rating')
                    ->options([5 => '5 bintang', 4 => '4 bintang', 3 => '3 bintang', 2 => '2 bintang', 1 => '1 bintang'])
                    ->default(5)
                    ->required(),
                Toggle::make('is_published')
                    ->label('Tampilkan di halaman utama')
                    ->default(true)
                    ->inline(false),
                Textarea::make('content')
                    ->label('Isi Testimoni')
                    ->required()
                    ->rows(4)
                    ->maxLength(500)
                    ->columnSpanFull(),
            ]);
    }
}
