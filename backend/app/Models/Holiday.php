<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasUuids;

    protected $fillable = ['date', 'name', 'archived_at'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public static function isActiveOn(string $date): bool
    {
        return static::query()
            ->whereDate('date', $date)
            ->whereNull('archived_at')
            ->exists();
    }
}
