<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\PackageReferences;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class destination extends Model
{
    use HasFactory, \App\Models\Concerns\SharedRecord;

    public const NAME = 'Title';
    public const WITHIN = [];
    public const PARENTS = [];
    protected $fillable = [
        'Title', 'user_id', 'name_key', 'approved_at'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected $casts = ['approved_at' => 'datetime'];

    public function hotels(): HasMany
    {
        return $this->hasMany(Hotel::class);
    }

    public function sharedLabel(): string
    {
        return $this->Title;
    }

    public function inUse(): bool
    {
        return $this->hotels()->exists() || PackageReferences::has('rooms', 'location', $this->id);
    }

    protected function moveTo(self $target): void
    {
        foreach ($this->hotels()->get() as $hotel) {
            $same = $target->hotels()->where('name_key', $hotel->name_key)->first();
            $same ? $hotel->mergeInto($same) : $hotel->update(['destination_id' => $target->id]);
        }
        PackageReferences::replace('rooms', 'location', $this->id, $target->id);
        // These two store the title itself.
        PackageReferences::replace('itinerary', 'destination', $this->Title, $target->Title);
        PackageReferences::replace('addons', 'source', $this->Title, $target->Title);
    }
}
