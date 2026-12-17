<?php

namespace App\Filament\Resources\Branches\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BranchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Cabang')
                    ->description('Jam operasional default (10:00 - 21:00) dibuat otomatis untuk cabang baru dan bisa diubah di menu Jam Operasional.')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Cabang')
                            ->placeholder('Contoh: The Climis Dago')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->helperText('Dipakai di link halaman utama, contoh: /?cabang=dago')
                            ->required()
                            ->alphaDash()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('address')
                            ->label('Alamat')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('maps_query')
                            ->label('Kata kunci Google Maps')
                            ->helperText('Opsional. Kosongkan untuk memakai alamat.')
                            ->maxLength(255),
                        TextInput::make('whatsapp')
                            ->label('No. WhatsApp')
                            ->placeholder('6281234567890')
                            ->helperText('Format internasional tanpa tanda +.')
                            ->tel()
                            ->maxLength(20),
                        TextInput::make('instagram')
                            ->label('Instagram')
                            ->prefix('@')
                            ->maxLength(255),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->inline(false),
                        FileUpload::make('image')
                            ->label('Foto Cabang')
                            ->image()
                            ->disk('public')
                            ->directory('branches')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('DP Reservasi')
                    ->description('Pelanggan wajib transfer DP dan upload bukti saat reservasi online, untuk mencegah pesanan fiktif. Isi 0 jika cabang ini tidak memakai DP.')
                    ->schema([
                        TextInput::make('down_payment_amount')
                            ->label('Nominal DP')
                            ->helperText('Jika total pesanan lebih kecil, DP mengikuti total pesanan.')
                            ->required()
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(20000)
                            ->prefix('Rp'),
                        TextInput::make('bank_name')
                            ->label('Bank / E-wallet')
                            ->placeholder('Contoh: BCA')
                            ->maxLength(255),
                        TextInput::make('bank_account_number')
                            ->label('No. Rekening')
                            ->maxLength(50),
                        TextInput::make('bank_account_name')
                            ->label('Atas Nama')
                            ->maxLength(255),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
