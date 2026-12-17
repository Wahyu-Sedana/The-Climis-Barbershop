<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Models\Branch;
use App\Services\LoyaltyProgram;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Layanan')
                    ->required()
                    ->maxLength(255),
                TextInput::make('price')
                    ->label('Harga')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp'),
                TextInput::make('duration_minutes')
                    ->label('Durasi')
                    ->required()
                    ->numeric()
                    ->minValue(15)
                    ->maxValue(240)
                    ->step(15)
                    ->suffix('menit')
                    ->default(30),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->inline(false),
                Toggle::make('is_loyalty_reward')
                    ->label('Jadikan hadiah poin')
                    ->helperText('Layanan ini gratis untuk pelanggan yang sudah '.LoyaltyProgram::POINTS_PER_REWARD.' kali reservasi selesai. Hanya satu layanan yang bisa jadi hadiah.')
                    ->inline(false),
                Textarea::make('description')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
                Repeater::make('branchServices')
                    ->label('Tersedia di Cabang')
                    ->helperText('Hapus cabang dari daftar jika layanan ini tidak tersedia di sana. Kosongkan harga cabang untuk memakai harga dasar.')
                    ->relationship()
                    ->schema([
                        Select::make('branch_id')
                            ->label('Cabang')
                            ->options(fn (): array => Branch::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->required()
                            ->distinct()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->native(false),
                        TextInput::make('price')
                            ->label('Harga di cabang ini')
                            ->placeholder('Sama dengan harga dasar')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp'),
                    ])
                    ->default(fn (): array => Branch::query()->orderBy('name')->pluck('id')
                        ->map(fn (int $branchId): array => ['branch_id' => $branchId, 'price' => null])
                        ->all())
                    ->columns(2)
                    ->addActionLabel('Tambah cabang')
                    ->reorderable(false)
                    ->columnSpanFull(),
                FileUpload::make('image')
                    ->label('Gambar')
                    ->image()
                    ->disk('public')
                    ->directory('services')
                    ->columnSpanFull(),
            ]);
    }
}
