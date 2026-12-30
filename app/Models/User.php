<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'website',
        'phone',
        'logo',
        'address',
        'color',
        'is_admin',
        'plan_ends_on',
        'starter_set',
        'agency_id',
        'highlights',
        'design',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'plan_ends_on' => 'date',
            'starter_set' => 'boolean',
            'highlights' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Packages need a category of the agency's own, so the starter set brings the names along.
        static::saved(function (self $user) {
            if ($user->starter_set && ($user->wasRecentlyCreated || $user->wasChanged('starter_set'))) {
                Category::whereIn('user_id', static::admins())->pluck('name')->unique()
                    ->each(fn ($name) => Category::firstOrCreate(['name' => $name, 'user_id' => $user->id]));
            }
        });
    }

    // The starter set is whatever the admins have saved.
    public static function admins(): Builder
    {
        return static::query()->where('is_admin', true)->select('id');
    }

    /** Days until the plan ends, negative once it has ended, null when it never ends. */
    public function planDaysLeft(): ?int
    {
        return $this->plan_ends_on && ! $this->isAdmin()
            ? (int) today('Asia/Kolkata')->diffInDays($this->plan_ends_on->copy()->shiftTimezone('Asia/Kolkata'))
            : null;
    }

    public function planEnded(): bool
    {
        return $this->planDaysLeft() !== null && $this->planDaysLeft() < 0;
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    // The agency a login works for: itself, or for staff the agency that added them.
    public function account(): self
    {
        return $this->agency_id ? $this->agency : $this;
    }

    public function agencyId(): int
    {
        return $this->agency_id ?? $this->id;
    }

    public function refund(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    // Without this Filament answers 403 whenever APP_ENV is not "local".
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() !== 'owner' || $this->isAdmin();
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function websiteupdate()
    {
        return $this->hasMany(WebsiteUpdate::class);
    }

    public function customPackages(): HasMany
    {
        return $this->hasMany(CustomPackage::class);
    }
}
