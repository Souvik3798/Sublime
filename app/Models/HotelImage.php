<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelImage extends Model
{
    use HasFactory;

    protected $fillable = ['hotel_id', 'images', 'user_id'];

    protected $casts = [
        'images' => 'array',
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The photos a customer sees for a room of this package, if there are any. */
    public static function forRoom(CustomPackage $package, array $room, ?RoomCategory $roomType): ?self
    {
        $photos = static::where('hotel_id', $room['hotel_name'])->get();
        $own = $photos->firstWhere('user_id', $package->user_id);
        // Older packages can use another agency's room, with its photos.
        $roomOwner = $photos->firstWhere('user_id', $roomType?->user_id);

        return $package->user?->starter_set
            ? $own ?? $roomOwner ?? $photos->whereIn('user_id', User::admins()->pluck('id'))->first()
            : $roomOwner ?? $own;
    }
}
