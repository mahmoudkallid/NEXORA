<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformPreference extends Model
{
    protected $fillable = ['id', 'name', 'contact', 'logo_path', 'order', 'show_paused', 'alerts'];

    protected $hidden = ['logo_path'];

    protected $attributes = ['version' => 1, 'name' => 'NEXORA', 'contact' => '', 'order' => 'name', 'show_paused' => false, 'alerts' => true];

    protected function casts(): array
    {
        return ['version' => 'integer', 'show_paused' => 'boolean', 'alerts' => 'boolean'];
    }

    public static function current(): self
    {
        return self::find(1) ?? new self(['id' => 1]);
    }

    public function data(): array
    {
        return ['name' => $this->name, 'contact' => $this->contact, 'order' => $this->order, 'showPaused' => $this->show_paused,
            'alerts' => $this->alerts, 'logo' => $this->logo_path ? route('owner.platform.logo', ['v' => $this->version], false) : ''];
    }
}
