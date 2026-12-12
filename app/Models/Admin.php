<?php

namespace App\Models;

use App\Models\Concerns\HasPortalAccess;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Melbedran\RolePermession\Concerns\HasRoles;

class Admin extends Authenticatable
{
    use HasPortalAccess, HasRoles, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    protected $fillable = ['name', 'email', 'password', 'mall_id', 'status'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'super_admin' => 'boolean', 'two_factor_confirmed_at' => 'datetime', 'version' => 'integer'];
    }

    public function managerData(): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'email' => $this->email,
            'status' => $this->status, 'version' => $this->version,
            'twoFactorEnabled' => $this->hasEnabledTwoFactorAuthentication(),
        ];
    }

    public function mall()
    {
        return $this->belongsTo(Mall::class);
    }

    public function scopeOfficers($query, ?int $mallId)
    {
        return $query->where('mall_id', $mallId ?? 0)->where('super_admin', false)
            ->whereHas('roles', fn ($role) => $role->where('name', 'officer'))
            ->whereDoesntHave('roles', fn ($role) => $role->where('name', '<>', 'officer'));
    }

    public function officerData(): array
    {
        return array_replace($this->managerData(), ['id' => 'officer:'.$this->id, 'recordId' => $this->id, 'role' => 'officer', 'storeName' => 'مركز التجميع']);
    }
}
