<?php

namespace App\Models;

use App\Support\PackageReferences;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hotel extends Model
{
    use HasFactory, \App\Models\Concerns\SharedRecord;

    public const NAME = 'hotelName';
    public const WITHIN = ['destination_id'];
    public const PARENTS = ['destination', 'hotel_category'];
    protected $table = 'hotels';

    protected $fillable = ['hotelName', 'hotel_category_id', 'destination_id', 'user_id', 'name_key', 'approved_at'];

    public function hotel_category(): BelongsTo
    {
        return $this->belongsTo(HotelCategory::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(destination::class);
    }

    public function room_category(): HasMany
    {
        return $this->hasMany(RoomCategory::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected $casts = ['approved_at' => 'datetime'];

    public function sharedLabel(): string
    {
        return "{$this->hotelName} – {$this->destination?->Title}";
    }

    public function inUse(): bool
    {
        return $this->room_category()->exists() || HotelImage::where('hotel_id', $this->id)->exists()
            || PackageReferences::has('rooms', 'hotel_name', $this->id);
    }

    // Each agency's room prices and photos stay its own; they only move to the kept hotel.
    protected function moveTo(self $target): void
    {
        $this->room_category()->update(['hotel_id' => $target->id]);
        HotelImage::where('hotel_id', $this->id)->update(['hotel_id' => $target->id]);
        PackageReferences::replace('rooms', 'hotel_name', $this->id, $target->id);
    }
}
