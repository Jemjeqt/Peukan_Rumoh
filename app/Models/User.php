<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_approved',
        'phone',
        'address',
        'store_name',
        'store_description',
        'store_logo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Append avatar field for API (Flutter compatibility)
    protected $appends = ['avatar'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_approved' => 'boolean',
            'suspended_until' => 'datetime',
        ];
    }

    // Accessor for avatar (maps to store_logo)
    public function getAvatarAttribute(): ?string
    {
        return $this->store_logo;
    }

    // Role Checks
    public function isPedagang(): bool
    {
        return $this->role === 'pedagang';
    }

    public function isKurir(): bool
    {
        return $this->role === 'kurir';
    }

    public function isPembeli(): bool
    {
        return $this->role === 'pembeli';
    }

    public function isSuspended(): bool
    {
        return (bool) $this->suspended_until?->isFuture();
    }

    public function scopeNotSuspended(Builder $query): void
    {
        $query->where(fn($query) => $query->whereNull('suspended_until')->orWhere('suspended_until', '<=', now()));
    }

    // Relationships
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Order::class, 'kurir_id');
    }

    public function returnPickups(): HasMany
    {
        return $this->hasMany(ProductReturn::class, 'kurir_id');
    }

    public function replacementDeliveries(): HasMany
    {
        return $this->hasMany(ProductReturn::class, 'replacement_kurir_id');
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }
}
