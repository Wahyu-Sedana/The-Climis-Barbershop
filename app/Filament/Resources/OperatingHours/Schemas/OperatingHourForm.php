<?php

namespace App\Filament\Resources\OperatingHours\Schemas;

use App\Models\OperatingHour;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class OperatingHourForm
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
                    ->preload()
                    ->live(),
                Select::make('day_of_week')
                    ->label('Hari')
                    ->options(OperatingHour::DAY_NAMES)
                    ->required()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('branch_id', $get('branch_id')),
                    )
                    ->validationMessages(['unique' => 'Hari ini sudah diatur untuk cabang tersebut.'])
                    ->native(false),
                Toggle::make('is_open')
                    ->label('Buka')
                    ->default(true)
                    ->inline(false),
                TimePicker::make('open_time')
                    ->label('Jam Buka')
                    ->seconds(false)
                    ->required(),
                TimePicker::make('close_time')
                    ->label('Jam Tutup')
                    ->seconds(false)
                    ->after('open_time')
                    ->required(),
            ]);
    }
}
