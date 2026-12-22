<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appraisal extends Model
{
    use HasUuids;

    protected $fillable = ['employee_id', 'reviewer_id', 'period_start', 'period_end', 'rating', 'achievements', 'improvements', 'goals', 'status', 'published_at'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'published_at' => 'datetime'];
    }

    public function employee(): BelongsTo { return $this->belongsTo(User::class, 'employee_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewer_id'); }
}
