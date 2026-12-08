<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasUuids;

    protected $fillable = ['project_id', 'title', 'assignee_id', 'due_date', 'status', 'archived_at'];
    protected $casts = ['due_date' => 'date', 'archived_at' => 'datetime'];

    public function project()  { return $this->belongsTo(Project::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assignee_id'); }
    public function attachments() { return $this->hasMany(WorkAttachment::class); }
}