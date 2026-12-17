<?php

namespace App\Filament\Resources\Services\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->label('Gambar')->disk('public')->square(),
                TextColumn::make('name')->label('Nama Layanan')->searchable()->sortable()
                    ->description(fn ($record): ?string => str($record->description)->limit(60)->toString() ?: null),
                TextColumn::make('price')->label('Harga Dasar')->money('IDR', locale: 'id', decimalPlaces: 0)->sortable(),
                TextColumn::make('branches.name')->label('Cabang')->badge()->placeholder('Belum tersedia'),
                TextColumn::make('duration_minutes')->label('Durasi')->suffix(' menit')->sortable(),
                TextColumn::make('reservation_items_count')->label('Total Dipesan')->counts('reservationItems')->sortable(),
                IconColumn::make('is_loyalty_reward')->label('Hadiah Poin')->boolean()->trueIcon(Heroicon::OutlinedGift)->falseIcon(null)->trueColor('warning'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
