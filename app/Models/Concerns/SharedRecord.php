<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * A name that exists once and is used by every agency (destinations, hotels, hotel types).
 * user_id is who added it; other agencies see it once approved_at is set.
 * Models define NAME (the name column), WITHIN (columns the name is unique within) and PARENTS (shared relations).
 */
trait SharedRecord
{
    abstract public function inUse(): bool;

    // Point everything that uses this record at $target.
    abstract protected function moveTo(self $target): void;

    protected static function bootSharedRecord(): void
    {
        static::saving(function (self $record) {
            $record->name_key = static::nameKey($record->{static::NAME});
        });
        // Deleting a used record would also remove agencies' prices or break saved packages.
        static::deleting(fn (self $record) => $record->inUse() ? false : null);
    }

    // "Sea Shell", "sea-shell " and "SeaShell" are the same name.
    public static function nameKey(string $name): string
    {
        return mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $name)) ?: mb_strtolower(trim($name));
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where(fn ($query) => $query->whereNotNull($query->qualifyColumn('approved_at'))
            ->orWhere($query->qualifyColumn('user_id'), auth()->user()?->agencyId()));
    }

    /** Add a record, or return the one that already has this name. */
    public static function share(array $data): static
    {
        $user = auth()->user();
        $record = static::firstOrCreate(
            ['name_key' => static::nameKey($data[static::NAME])] + Arr::only($data, static::WITHIN),
            ['user_id' => $user->agencyId(), 'approved_at' => $user->isAdmin() ? now() : null] + $data,
        );
        // A second agency entering the same name confirms it, and could not use it otherwise.
        if (! $record->approved_at && $record->user_id !== $user->agencyId()) {
            $record->approve();
        }

        return $record;
    }

    public function sameNameExists(array $data): bool
    {
        return static::where('name_key', static::nameKey($data[static::NAME]))
            ->where(Arr::only($data, static::WITHIN))->whereKeyNot($this->getKey())->exists();
    }

    public function approve(): void
    {
        $this->approved_at ??= now();
        $this->save();
        foreach (static::PARENTS as $relation) {
            $this->$relation?->approve();
        }
    }

    public function mergeInto(self $target): void
    {
        if ($this->is($target)) {
            return;
        }
        DB::transaction(function () use ($target) {
            $this->moveTo($target);
            if ($this->approved_at) {
                $target->approve();
            }
            if (! $this->delete()) {
                throw new \RuntimeException("{$this->{static::NAME}} is still in use after merging.");
            }
        });
    }
}
