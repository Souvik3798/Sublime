<?php

namespace App\Filament\Concerns;

use Filament\Notifications\Notification;

// For the create pages of notes, terms and refund policies: every line typed becomes a point of its own.
trait CreatesPoints
{
    public function create(bool $another = false): void
    {
        $points = array_filter(array_map('trim', preg_split('/\R/u', $this->form->getState()['point'])), 'filled');
        foreach ($points as $point) {
            static::getModel()::create(['point' => $point, 'user_id' => auth()->user()?->agencyId()]);
        }

        Notification::make()->title('Saved')->success()->send();
        $this->redirect(static::getResource()::getUrl($another ? 'create' : 'index'));
    }
}
