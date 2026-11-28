<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Strike extends Model
{
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'user_id',
        'issued_by',
        'reason',
        'penalty_amount',
        'is_automatic',
        'revoked_at',
        'revoked_by',
        'revoked_reason',
    ];

    protected function casts(): array
    {
        return [
            'penalty_amount' => 'decimal:2',
            'is_automatic' => 'boolean',
            'revoked_at' => 'datetime',
        ];
    }

    public function user()     { return $this->belongsTo(User::class); }
    public function issuer()   { return $this->belongsTo(User::class, 'issued_by'); }
    public function warnings() { return $this->hasMany(Warning::class); }

    
}