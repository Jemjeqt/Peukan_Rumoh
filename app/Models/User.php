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
        'avatar',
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

    // Foto profil; selama belum ada, logo toko yang dipakai.
    public function getAvatarAttribute(?string $value): ?string
    {
        return $value ?? $this->store_logo;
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

    /**
     * Chat hanya untuk pihak yang saling berurusan: percakapan yang sudah ada,
     * pembeli yang bertanya ke pedagang, atau dua pihak dalam satu pesanan.
     */
    public function bolehMengobrolDengan(User $lain): bool
    {
        if ($this->id === $lain->id) {
            return false;
        }

        if ($this->isPembeli() && $lain->isPedagang()) {
            return true;
        }

        if (Message::conversation($this->id, $lain->id)->exists()) {
            return true;
        }

        $terlibat = fn (int $id) => function (Builder $query) use ($id) {
            $query->where('user_id', $id)
                ->orWhere('seller_id', $id)
                ->orWhere('kurir_id', $id)
                ->orWhereHas('productReturn', fn (Builder $return) => $return
                    ->where('kurir_id', $id)
                    ->orWhere('replacement_kurir_id', $id));
        };

        return Order::where($terlibat($this->id))->where($terlibat($lain->id))->exists();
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
