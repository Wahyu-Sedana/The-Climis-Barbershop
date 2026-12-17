<?php

namespace App\Filament\Resources\Branches\Tables;

use App\Models\Branch;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class BranchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('image')->label('Foto')->disk('public')->square(),
                TextColumn::make('name')->label('Nama Cabang')->searchable()->sortable()
                    ->description(fn (Branch $record): string => $record->address),
                TextColumn::make('whatsapp')->label('WhatsApp')->placeholder('-'),
                TextColumn::make('barbers_count')->label('Kapster')->counts('barbers')->sortable(),
                TextColumn::make('services_count')->label('Layanan')->counts('services')->sortable(),
                TextColumn::make('down_payment_amount')->label('DP')->money('IDR', locale: 'id', decimalPlaces: 0)->sortable(),
                TextColumn::make('reservations_count')->label('Total Reservasi')->counts('reservations')->sortable(),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Branch $record): bool => $record->barbers()->exists() || $record->reservations()->exists()),
            ]);
    }
}
