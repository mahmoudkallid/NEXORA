<?php

namespace App\Models;

use App\Events\CommerceChanged;
use Illuminate\Database\Eloquent\Model;

class OperationEvent extends Model
{
    protected $fillable = ['source_key', 'kind', 'context'];

    protected function casts(): array
    {
        return ['context' => 'array'];
    }

    public static function record(string $key, string $kind, array $context): self
    {
        $event = self::firstOrCreate(['source_key' => $key], ['kind' => $kind, 'context' => $context]);
        if ($event->wasRecentlyCreated) {
            event(new CommerceChanged($event->id));
        }

        return $event;
    }
}
