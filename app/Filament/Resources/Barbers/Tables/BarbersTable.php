<?php

namespace App\Filament\Resources\Barbers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BarbersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo')->label('Foto')->disk('public')->circular()
                    ->defaultImageUrl(fn ($record): string => 'https://ui-avatars.com/api/?background=111827&color=f59e0b&name='.urlencode($record->name)),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('branch.name')->label('Cabang')->badge()->sortable(),
                TextColumn::make('specialty')->label('Keahlian')->placeholder('-'),
                TextColumn::make('phone')->label('No. HP')->placeholder('-'),
                TextColumn::make('reservations_count')->label('Total Reservasi')->counts('reservations')->sortable(),
                TextColumn::make('reservations_avg_rating')->label('Rating')->avg('reservations', 'rating')->sortable()
                    ->numeric(decimalPlaces: 1)->placeholder('-')->icon(Heroicon::Star)->iconColor('warning'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->filters([
                SelectFilter::make('branch')->label('Cabang')->relationship('branch', 'name'),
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
