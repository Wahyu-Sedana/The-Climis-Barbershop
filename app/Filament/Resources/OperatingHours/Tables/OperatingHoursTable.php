<?php

namespace App\Filament\Resources\OperatingHours\Tables;

use App\Models\OperatingHour;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class OperatingHoursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultGroup(Group::make('branch.name')->label('Cabang')->collapsible())
            ->defaultSort('day_of_week')
            ->paginated(false)
            ->columns([
                TextColumn::make('day_of_week')->label('Hari')
                    ->formatStateUsing(fn (int $state): string => OperatingHour::DAY_NAMES[$state] ?? '-'),
                TextColumn::make('open_time')->label('Jam Buka')->time('H:i'),
                TextColumn::make('close_time')->label('Jam Tutup')->time('H:i'),
                ToggleColumn::make('is_open')->label('Buka'),
            ])
            ->filters([
                SelectFilter::make('branch')->label('Cabang')->relationship('branch', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
