<?php

namespace App\Filament\Concerns;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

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
        return static::seesAllAgencies() ? $query : $query->where($query->qualifyColumn('user_id'), auth()->user()?->agencyId());
    }

    // The agency's own records, last so they win over an admin's with the same name, plus the starter set if it has it.
    protected static function withStarterSet(Builder $query): Builder
    {
        if (static::seesAllAgencies() || ! auth()->user()?->account()->starter_set) {
            return static::own($query);
        }

        return $query->where(fn ($query) => $query->where('user_id', auth()->user()?->agencyId())->orWhereIn('user_id', User::admins()))
            ->orderByRaw('user_id = ?', [auth()->user()?->agencyId()]);
    }

    /**
     * Choices for a price list in the package form. Ids already saved on the package stay valid,
     * also after the starter set is switched off.
     */
    protected static function priceList(Builder $query, string $name, array $savedIds): Collection
    {
        $agency = auth()->user()?->agencyId();
        $saved = $query->getModel()->newQuery()->whereKey(array_filter($savedIds))->get();

        return static::withStarterSet($query)->get()->sortByDesc(fn ($item) => $item->user_id === $agency)->concat($saved)->unique('id')
            ->mapWithKeys(fn ($item) => [$item->id => $item->$name . ($item->user_id === $agency || static::seesAllAgencies() ? '' : ' (starter set)')]);
    }

    protected static function seesAllAgencies(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'owner' && auth()->user()?->isAdmin();
    }

    // The agency a form's record belongs to. Only admins may take it from the form, which a browser can change.
    protected static function formAgency(Get $get): ?int
    {
        return static::seesAllAgencies() ? (int) $get('user_id') : auth()->user()?->agencyId();
    }

    protected static function agencyFilter(): SelectFilter
    {
        return SelectFilter::make('user_id')
            ->label('Agency')
            ->relationship('user', 'name', fn (Builder $query) => $query->whereNull('agency_id'))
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
