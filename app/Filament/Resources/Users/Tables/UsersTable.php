<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\LoyaltyProgram;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => LoyaltyProgram::withPointTotals($query))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('phone')->label('No. HP')->searchable()->placeholder('-'),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('role')->label('Peran')->badge(),
                TextColumn::make('reservations_count')->label('Total Reservasi')->counts('reservations')->sortable(),
                TextColumn::make('point_balance')->label('Poin')
                    ->state(fn (User $record): int => max(0, (int) $record->earned_points * LoyaltyProgram::POINTS_PER_VISIT - (int) $record->spent_points))
                    ->badge()
                    ->color(fn (User $record): string => (int) $record->earned_points - (int) $record->spent_points >= LoyaltyProgram::POINTS_PER_REWARD ? 'success' : 'warning')
                    ->description(fn (User $record): string => $record->earned_points.' reservasi selesai'),
                TextColumn::make('created_at')->label('Terdaftar')->date('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Peran')->options(UserRole::class)->default(UserRole::Customer->value),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (User $record): bool => $record->is(auth()->user())),
            ]);
    }
}
