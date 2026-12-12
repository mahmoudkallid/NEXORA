<?php

namespace App\Models;

use App\Models\Concerns\HasPortalAccess;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Melbedran\RolePermession\Concerns\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPortalAccess, HasRoles, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    protected $attributes = ['status' => 'active'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'city',
        'area',
        'addresses',
        'store_id',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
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
            'two_factor_confirmed_at' => 'datetime',
            'addresses' => 'array',
            'version' => 'integer',
        ];
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function shoppingCart()
    {
        return $this->hasOne(ShoppingCart::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function hasStore(): bool
    {
        return $this->store_id !== null;
    }

    public function vendorData(): array
    {
        return [
            'id' => (string) $this->id, 'name' => $this->name, 'email' => $this->email,
            'status' => $this->status, 'version' => $this->version,
            'store' => (string) $this->store_id, 'storeName' => $this->store?->name,
            'role' => 'vendor', 'twoFactorEnabled' => $this->hasEnabledTwoFactorAuthentication(),
        ];
    }
}
