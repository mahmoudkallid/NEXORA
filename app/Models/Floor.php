<?php

namespace App\Models;

use App\Models\Concerns\TranslatesContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Floor extends Model
{
    use TranslatesContent;

    protected $with = ['contentTranslations'];

    protected $fillable = ['mall_id', 'name', 'capacity'];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'version' => 'integer'];
    }

    public function mall()
    {
        return $this->belongsTo(Mall::class);
    }

    public function stores()
    {
        return $this->hasMany(Store::class);
    }

    // Call while holding the mall lock, shared by floor and store mutations.
    public function assertCapacity(?Store $except = null): void
    {
        $occupied = $this->stores()->where('status', 'active')
            ->when($except?->exists, fn ($query) => $query->where('id', '<>', $except->id))->count();
        if ($this->capacity && $occupied >= $this->capacity) {
            throw ValidationException::withMessages(['floor' => 'الطابق ممتلئ بالمتاجر النشطة. زد سعته أو اختر طابقًا آخر.']);
        }
    }

    public function managerData(): array
    {
        return ['id' => (string) $this->id, 'name' => $this->name, 'capacity' => $this->capacity, 'version' => $this->version];
    }
}
