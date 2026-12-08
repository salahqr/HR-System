<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasUuids;

    protected $table = 'attendance';

    protected $fillable = [
        'user_id',
        'date',
        'come_in',
        'get_out',
        'status',
        'verification_method',
        'edited_by',
        'edit_reason',
        'last_scan_at',
        'break_minutes',
    ];


    protected function casts(): array
    {
        return [
            'date' => 'date',
            'come_in' => 'datetime',
            'get_out' => 'datetime',
            'last_scan_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
