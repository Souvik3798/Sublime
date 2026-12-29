<?php

namespace App\Filament\Concerns;

use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\HtmlString;

// One look for both panels: agency (id "admin", /admin) and admin (id "owner", /owner).
trait TourCraftLook
{
    protected function look(Panel $panel): Panel
    {
        // Agencies see their own name beside the logo while they work.
        $name = fn (): string => $panel->getId() === 'admin' && auth()->check() ? auth()->user()->account()->name : 'Tour Craft';
        $logo = fn (string $file): HtmlString => new HtmlString(
            '<span class="flex h-full items-center gap-x-3">'
            . '<img src="' . e(asset("Images/{$file}")) . '" alt="" style="height: 100%">'
            . '<span class="text-xl font-bold tracking-tight text-gray-950 dark:text-white">' . e($name()) . '</span></span>'
        );

        return $panel
            ->colors(['primary' => Color::Sky])
            ->brandName($name)
            ->brandLogo(fn () => $logo('brand.png'))
            ->darkModeBrandLogo(fn () => $logo('brand-dark.png'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('Images/brand.png'))
            ->maxContentWidth(MaxWidth::Full)
            ->sidebarCollapsibleOnDesktop()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->navigationGroups([
                NavigationGroup::make('Bookings'),
                NavigationGroup::make('Hotels'),
                NavigationGroup::make('Transport'),
                NavigationGroup::make('Extras'),
                NavigationGroup::make('Templates')->collapsed(),
                NavigationGroup::make('Policies')->collapsed(),
                NavigationGroup::make('Tools'),
            ]);
    }
}
