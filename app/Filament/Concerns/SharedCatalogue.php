<?php

namespace App\Filament\Concerns;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// For resources whose model uses SharedRecord: one list for every agency, looked after by the admin.
trait SharedCatalogue
{
    use OwnRecordsOnly;

    public static function own(Builder $query): Builder
    {
        return static::seesAllAgencies() ? $query : $query->visible();
    }

    // Once shared, a change would affect every agency, so only the admin can make it.
    public static function canEdit(Model $record): bool
    {
        return static::seesAllAgencies() || (! $record->approved_at && $record->user_id === auth()->user()?->agencyId());
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record) && ! $record->inUse();
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return static::seesAllAgencies() ? (static::getModel()::whereNull('approved_at')->count() ?: null) : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Waiting for approval';
    }

    public static function nameField(): TextInput
    {
        $name = static::getModel()::NAME;

        return TextInput::make($name)
            ->required()
            ->maxLength(255)
            ->autocomplete('off')
            ->datalist(fn () => static::getEloquentQuery()->orderBy($name)->pluck($name))
            ->helperText('Start typing to see what is already in the shared list.')
            ->rule(fn (?Model $record, Get $get) => function (string $attribute, $value, \Closure $fail) use ($record, $get, $name) {
                $within = collect(static::getModel()::WITHIN)->mapWithKeys(fn ($field) => [$field => $get($field)])->all();
                if ($record && is_a($record, static::getModel()) && $record->sameNameExists([$name => $value] + $within)) {
                    $fail('This name is already in the shared list.');
                }
            });
    }

    protected static function sharedColumns(): array
    {
        return [
            static::agencyColumn()->label('Added by')->placeholder('Removed agency'),
            TextColumn::make('approved_at')
                ->label('Status')
                ->badge()
                ->state(fn (Model $record) => $record->approved_at ? 'Shared' : 'Waiting for approval')
                ->color(fn (Model $record) => $record->approved_at ? 'success' : 'warning'),
        ];
    }

    protected static function sharedFilters(): array
    {
        return [
            static::agencyFilter()->label('Added by'),
            TernaryFilter::make('approved_at')
                ->label('Status')
                ->nullable()
                ->trueLabel('Shared')
                ->falseLabel('Waiting for approval'),
        ];
    }

    protected static function sharedActions(): array
    {
        return [
            Action::make('approve')
                ->icon('heroicon-o-check')
                ->color('success')
                ->visible(fn (Model $record) => static::seesAllAgencies() && ! $record->approved_at)
                ->action(function (Model $record) {
                    $record->approve();
                    Notification::make()->success()->title('Every agency can now use it')->send();
                }),
            Action::make('merge')
                ->icon('heroicon-o-arrows-pointing-in')
                ->color('gray')
                ->visible(fn () => static::seesAllAgencies())
                ->modalHeading(fn (Model $record) => "Merge {$record->{$record::NAME}}")
                ->modalDescription('Everything that uses this record, including saved packages and agencies\' prices, will use the one you choose. This record is then removed. It cannot be undone.')
                ->modalSubmitActionLabel('Merge')
                ->form(fn (Model $record) => [
                    Select::make('target')
                        ->label('Keep this one')
                        ->options($record::whereKeyNot($record->getKey())->orderBy($record::NAME)->get()
                            ->mapWithKeys(fn ($other) => [$other->getKey() => $other->sharedLabel()]))
                        ->searchable()
                        ->required(),
                ])
                ->action(function (Model $record, array $data) {
                    $record->mergeInto($record::findOrFail($data['target']));
                    Notification::make()->success()->title('Merged')->send();
                }),
        ];
    }
}
