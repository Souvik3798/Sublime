<?php

namespace App\Providers;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The forms carry user_id in the browser, where it can be changed. In the agency panel a record
        // always belongs to the logged-in agency, whatever was sent.
        Event::listen('eloquent.saving: App\\Models\\*', function (string $event, array $models) {
            $record = $models[0];
            if (! array_key_exists('user_id', $record->getDirty()) || ! auth()->hasUser() || Filament::getCurrentPanel()?->getId() !== 'admin') {
                return;
            }
            $record->user_id = $record->exists ? $record->getOriginal('user_id') : auth()->user()->agencyId();
        });
    }
}
