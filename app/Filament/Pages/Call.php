<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class Call extends Page
{
    protected static ?string $navigationIcon = 'heroicon-s-phone-x-mark';
    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.call';

    // Hidden until a provider is chosen; remove this method to bring the page back.
    public static function canAccess(): bool
    {
        return false;
    }
}
