<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CustomPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'customers_id',
        'cid',
        'adults',
        'childgreaterthan5',
        'childlessthan5',
        'dateofarrival',
        'dateofdeparture',
        'category_id',
        'days',
        'nights',
        'name',
        'description',
        'inclusions',
        'exclusions',
        'itinerary',
        'rooms',
        'cruz',
        'vehicle',
        'luggage',
        'place',
        'fee',
        'addons',
        'price',
        'voucher',
        'margin',
        'user_id',
        'water_sports',
        'price_display',
        'design',
    ];

    // What happened to one quote; a copy of the package starts fresh.
    public const TRACKING = ['viewed_at', 'lost_at', 'accepted_at', 'accepted_by', 'accepted_total'];

    protected $casts = [
        'inclusions' => 'array',
        'exclusions' => 'array',
        'itinerary' => 'array',
        'rooms' => 'array',
        'cruz' => 'array',
        'vehicle' => 'array',
        'addons' => 'array',
        'place' => 'array',
        'water_sports' => 'array',
        'dateofarrival' => 'date',
        'dateofdeparture' => 'date',
        'viewed_at' => 'datetime',
        'lost_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // A confirmed booking is no longer a lost quote.
        static::saving(function (self $package) {
            if ($package->voucher) {
                $package->lost_at = null;
            }
        });
    }

    public function bookingStatus(): string
    {
        return match (true) {
            (bool) $this->voucher => 'Confirmed',
            $this->lost_at !== null => 'Lost',
            $this->accepted_at !== null => 'Accepted by customer',
            default => 'Not confirmed',
        };
    }

    public function openForAcceptance(): bool
    {
        return ! $this->voucher && ! $this->lost_at && ! $this->dateofarrival?->endOfDay()->isPast();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function customers(): BelongsTo
    {
        return $this->belongsTo(Customers::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(destination::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function addon(): BelongsTo
    {
        return $this->belongsTo(Addon::class);
    }

    public function ferry(): BelongsTo
    {
        return $this->belongsTo(Ferry::class);
    }
}
