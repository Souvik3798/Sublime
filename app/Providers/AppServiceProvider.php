<?php

namespace App\Providers;

use App\Models\Addon;
use App\Models\Cab;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\Entryfees;
use App\Models\Ferry;
use App\Models\RoomCategory;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Tables;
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
            if (! auth()->hasUser() || Filament::getCurrentPanel()?->getId() !== 'admin') {
                return;
            }
            if (array_key_exists('user_id', $record->getDirty())) {
                $record->user_id = $record->exists ? $record->getOriginal('user_id') : auth()->user()->agencyId();
            }
            // Nor can it be linked to another agency's customer, category or package.
            foreach (['customers_id' => Customers::class, 'category_id' => Category::class, 'custom_package' => CustomPackage::class] as $field => $model) {
                abort_if($record->isDirty($field) && $model::whereKey($record->$field)->where('user_id', '!=', auth()->user()->agencyId())->exists(), 403);
            }
        });

        // What the database columns can hold; more than that would be an error page instead of a message.
        TextInput::configureUsing(fn (TextInput $input) => $input
            ->maxLength(fn (TextInput $component) => $component->isNumeric() ? null : 255)
            ->minValue(fn (TextInput $component) => $component->isNumeric() ? 0 : null)
            ->maxValue(fn (TextInput $component) => $component->isNumeric() ? 99999999 : null));
        Textarea::configureUsing(fn (Textarea $input) => $input->maxLength(20000));

        foreach ([Actions\DeleteAction::class, Tables\Actions\DeleteAction::class, Tables\Actions\DeleteBulkAction::class] as $action) {
            $action::configureUsing(fn ($action) => $action->modalDescription(fn ($action) => match ($action->getModel()) {
                Cab::class, Ferry::class, Addon::class, Entryfees::class, RoomCategory::class => 'Saved packages that use it keep their price, but its name disappears from the customer\'s page.',
                CustomPackage::class => 'Payments for this package stay in the list, but their vouchers can no longer be opened. It cannot be undone.',
                default => __('filament-actions::modal.confirmation'),
            }), isImportant: true);
        }
    }
}
