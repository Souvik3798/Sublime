<?php

namespace App\Filament\Pages;

use App\Models\CustomPackage;
use App\Support\CustomerPage;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

// Where an agency picks the look its customers see.
class QuotationDesign extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-swatch';
    protected static ?string $navigationGroup = 'Bookings';
    protected static ?int $navigationSort = 90;
    protected static ?string $title = 'Quotation design';
    protected static string $view = 'filament.pages.quotation-design';

    // Like staff logins, a choice for the whole agency.
    public static function canAccess(): bool
    {
        return ! auth()->user()?->agency_id;
    }

    protected function getViewData(): array
    {
        return [
            'designs' => CustomerPage::DESIGNS,
            'current' => CustomerPage::agencyDesign(auth()->user()),
            'canPreview' => CustomPackage::where('user_id', auth()->id())->exists(),
        ];
    }

    public function choose(string $design): void
    {
        abort_unless(static::canAccess() && isset(CustomerPage::DESIGNS[$design]), 403);
        auth()->user()->update(['design' => $design]);

        Notification::make()->title(CustomerPage::DESIGNS[$design][0] . ' is now your default design')->success()->send();
    }
}
