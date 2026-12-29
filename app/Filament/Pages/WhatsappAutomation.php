<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class WhatsappAutomation extends Page
{
    protected static ?string $navigationIcon = 'heroicon-s-chat-bubble-left-ellipsis';
    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.whatsapp-automation';

    // Hidden until a provider is chosen; remove this method to bring the page back.
    public static function canAccess(): bool
    {
        return false;
    }
}
