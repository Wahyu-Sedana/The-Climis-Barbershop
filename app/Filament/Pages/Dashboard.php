<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class Dashboard extends BaseDashboard
{
    protected static string|UnitEnum|null $navigationGroup = 'Utama';

    protected static ?int $navigationSort = 0;

    /**
     * Sidebar uses a timeline style, so navigation items have no icons.
     */
    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }
}
