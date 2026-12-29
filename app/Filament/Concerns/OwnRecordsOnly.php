<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait OwnRecordsOnly
{
    // Filtering only the table still leaves /{id}/edit open to other agencies' records.
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }
}
