<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryChange extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'changed_by', 'previous_amount', 'new_amount', 'effective_date', 'reason'];

    protected function casts(): array { return ['effective_date' => 'date', 'previous_amount' => 'decimal:2', 'new_amount' => 'decimal:2']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function changedBy(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }
}
