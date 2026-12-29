<?php

namespace App\Filament\Concerns;

use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

// Shared by the agency (admin) and owner panels: agencies see their own records, the owner sees all.
trait OwnRecordsOnly
{
    // Filtering only the table still leaves /{id}/edit open to other agencies' records.
    public static function getEloquentQuery(): Builder
    {
        return static::own(parent::getEloquentQuery());
    }

    public static function own(Builder $query): Builder
    {
        return static::seesAllAgencies() ? $query : $query->where($query->qualifyColumn('user_id'), auth()->id());
    }

    protected static function seesAllAgencies(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'owner' && auth()->user()?->isAdmin();
    }

    protected static function agencyFilter(): SelectFilter
    {
        return SelectFilter::make('user_id')
            ->label('Agency')
            ->relationship('user', 'name')
            ->searchable()
            ->preload()
            ->visible(fn () => static::seesAllAgencies());
    }

    public static function agencyColumn(): TextColumn
    {
        return TextColumn::make('user.name')
            ->label('Agency')
            ->badge()
            ->color('gray')
            ->searchable()
            ->visible(fn () => static::seesAllAgencies());
    }
}
