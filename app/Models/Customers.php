<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customers extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer',
        'cid',
        'number',
        'adults',
        'childgreaterthan5',
        'childlessthan5',
        'dateofarrival',
        'dateofdeparture',
        'user_id'
    ];

    protected $casts = [
        'dateofarrival' => 'date',
        'dateofdeparture' => 'date'
    ];

    /** The saved numbers as digits only, without incomplete ones. */
    public function numbers(): array
    {
        $numbers = array_map(fn ($number) => ltrim(preg_replace('/\D/', '', $number), '0'), preg_split('/[,\/]/', (string) $this->number));

        return array_values(array_filter($numbers, fn ($number) => strlen($number) >= 10));
    }

    public function hasNumber(string $typed): bool
    {
        $typed = ltrim(preg_replace('/\D/', '', $typed), '0');

        // Either one may be written without its country code; 8 digits is the shortest full number abroad.
        return strlen($typed) >= 8 && collect($this->numbers())
            ->contains(fn ($number) => str_ends_with($number, $typed) || str_ends_with($typed, $number));
    }

    public function custompackage(): HasMany
    {
        return $this->hasMany(CustomPackage::class);
    }

    public function payment(): HasMany
    {
        return $this->hasMany(payment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
