<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkAttachment extends Model
{
    use HasUuids;

    protected $table = 'work_attachments';

    protected $fillable = [
        'project_id',
        'task_id',
        'uploaded_by',
        'original_name',
        'storage_path',
        'mime_type',
        'size_bytes',
    ];

    protected $hidden = ['storage_path'];
    protected $appends = ['download_url', 'preview_url'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getDownloadUrlAttribute(): string
    {
        if ($this->project_id) {
            return "/api/projects/{$this->project_id}/attachments/{$this->id}/download";
        }

        return "/api/tasks/{$this->task_id}/attachments/{$this->id}/download";
    }

    public function getPreviewUrlAttribute(): ?string
    {
        if (!in_array($this->mime_type, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            return null;
        }

        if ($this->project_id) {
            return "/api/projects/{$this->project_id}/attachments/{$this->id}/preview";
        }

        return "/api/tasks/{$this->task_id}/attachments/{$this->id}/preview";
    }
}
