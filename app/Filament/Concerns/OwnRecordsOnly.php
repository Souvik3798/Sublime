<?php

namespace App\Filament\Concerns;

use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;

// Shared by the agency (admin) and owner panels: agencies see their own records, the owner sees all.
trait OwnRecordsOnly
{
    // Filtering only the table still leaves /{id}/edit open to other agencies' records.
    public static function getEloquentQuery(): Builder
    {
        return static::own(parent::getEloquentQuery());
    }

    protected static function own(Builder $query): Builder
    {
        return static::seesAllAgencies() ? $query : $query->where($query->qualifyColumn('user_id'), auth()->id());
    }

    protected static function seesAllAgencies(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'owner' && auth()->user()?->isAdmin();
    }

    protected static function agencyColumn(): TextColumn
    {
        return TextColumn::make('user.name')
            ->label('Agency')
            ->searchable()
            ->visible(fn () => static::seesAllAgencies());
    }
}
