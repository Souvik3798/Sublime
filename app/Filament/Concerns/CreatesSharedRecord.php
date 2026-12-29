<?php

namespace App\Filament\Concerns;

use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

// For create pages of SharedCatalogue resources: a name that exists is reused, never added twice.
trait CreatesSharedRecord
{
    protected function handleRecordCreation(array $data): Model
    {
        return static::getModel()::share($data);
    }

    protected function getCreatedNotification(): ?Notification
    {
        $record = $this->getRecord();

        return match (true) {
            ! $record->wasRecentlyCreated => Notification::make()->info()
                ->title('Already in the shared list')
                ->body("Nothing was added twice. You can use {$record->{$record::NAME}} right away."),
            ! $record->approved_at => Notification::make()->success()
                ->title('Added')
                ->body('You can use it now. Other agencies will see it once it is approved.'),
            default => Notification::make()->success()->title('Added to the shared list'),
        };
    }
}
