<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warning extends Model
{
    protected $fillable = [
        'user_id',
        'issued_by',
        'reason',
        'strike_id',
        'revoked_at',
        'revoked_by',
        'revoked_reason',
    ];

    protected function casts(): array
    {
        return [
            'revoked_at' => 'datetime',
        ];
    }

    public function user()   { return $this->belongsTo(User::class); }
    public function issuer() { return $this->belongsTo(User::class, 'issued_by'); }
    public function strike() { return $this->belongsTo(Strike::class); }


    
}