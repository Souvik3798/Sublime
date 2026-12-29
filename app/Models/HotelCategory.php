<?php

namespace App\Models;

use App\Support\PackageReferences;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelCategory extends Model
{
    use HasFactory, \App\Models\Concerns\SharedRecord;

    public const NAME = 'category';
    public const WITHIN = [];
    public const PARENTS = [];

    protected $fillable = [
        'id',
        'category', 'user_id', 'name_key', 'approved_at'
    ];

    public function hotel(): HasMany
    {
        return $this->hasMany(Hotel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected $casts = ['approved_at' => 'datetime'];

    public function sharedLabel(): string
    {
        return $this->category;
    }

    public function inUse(): bool
    {
        return $this->hotel()->exists() || PackageReferences::has('rooms', 'hotel_type', $this->id)
            || payment::where('hotel_type', $this->id)->exists();
    }

    protected function moveTo(self $target): void
    {
        $this->hotel()->update(['hotel_category_id' => $target->id]);
        payment::where('hotel_type', $this->id)->update(['hotel_type' => $target->id]);
        PackageReferences::replace('rooms', 'hotel_type', $this->id, $target->id);
    }
}
