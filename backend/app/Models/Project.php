<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'description', 'lead_id', 'start_date', 'due_date', 'status', 'archived_at'];
    protected $casts = ['start_date' => 'date', 'due_date' => 'date', 'archived_at' => 'datetime'];

    public function lead()        { return $this->belongsTo(User::class, 'lead_id'); }
    public function departments() { return $this->belongsToMany(Department::class, 'project_departments'); }
    public function members()     { return $this->belongsToMany(User::class, 'project_members'); }
    public function tasks()       { return $this->hasMany(Task::class); }
    public function attachments() { return $this->hasMany(WorkAttachment::class); }

    // projects the user is allowed to see
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isHrOrAbove()) return $query;

        $deptIds = $user->headedDepartments()->pluck('id');

        return $query->where(function ($q) use ($user, $deptIds) {
            $q->where('lead_id', $user->id)
              ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id))
              ->orWhereHas('departments', fn ($d) => $d->whereIn('departments.id', $deptIds));
        });
    }

    // edit details, lead, departments, archive
    public function canManage(User $user): bool
    {
        if ($user->isHrOrAbove()) return true;

        return $this->lead_id === $user->id || $this->departments()
            ->whereIn('departments.id', $user->headedDepartments()->pluck('id'))
            ->exists();
    }

    // members, tasks, status
    public function canWork(User $user): bool
    {
        return $this->lead_id === $user->id || $this->canManage($user);
    }

    public function isFinished(): bool { return in_array($this->status, ['completed', 'cancelled'], true); }
    public function isLocked(): bool   { return $this->archived_at !== null || $this->isFinished(); }
}