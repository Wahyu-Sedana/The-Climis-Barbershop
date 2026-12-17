<?php

namespace App\Filament\Resources\OperatingHours;

use App\Filament\Resources\OperatingHours\Pages\CreateOperatingHour;
use App\Filament\Resources\OperatingHours\Pages\EditOperatingHour;
use App\Filament\Resources\OperatingHours\Pages\ListOperatingHours;
use App\Filament\Resources\OperatingHours\Schemas\OperatingHourForm;
use App\Filament\Resources\OperatingHours\Tables\OperatingHoursTable;
use App\Models\OperatingHour;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class OperatingHourResource extends Resource
{
    protected static ?string $model = OperatingHour::class;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Jam Operasional';

    protected static ?string $pluralModelLabel = 'Jam Operasional';

    public static function form(Schema $schema): Schema
    {
        return OperatingHourForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OperatingHoursTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOperatingHours::route('/'),
            'create' => CreateOperatingHour::route('/create'),
            'edit' => EditOperatingHour::route('/{record}/edit'),
        ];
    }
}
