<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\WorkAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WorkAttachmentController extends Controller
{
    private const ALLOWED_MIMES = [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
    ];

    private const PREVIEW_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    public function storeProject(Request $request, Project $project)
    {
        abort_unless($project->canWork($request->user()), 403);
        abort_if($project->isLocked(), 422, 'Project is closed or archived');

        $file = $this->validatedFile($request);
        $attachment = $this->saveAttachment($file, [
            'project_id' => $project->id,
            'task_id' => null,
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json($attachment->load('uploader:id,name'), 201);
    }

    public function storeTask(Request $request, Task $task)
    {
        $project = $task->project;
        $actor = $request->user();

        abort_unless($task->assignee_id === $actor->id || $project->canWork($actor), 403);
        abort_if($project->isLocked() || $task->archived_at, 422, 'Project or task is closed or archived');

        $file = $this->validatedFile($request);
        $attachment = $this->saveAttachment($file, [
            'project_id' => null,
            'task_id' => $task->id,
            'uploaded_by' => $actor->id,
        ]);

        return response()->json($attachment->load('uploader:id,name'), 201);
    }

    public function downloadProject(Request $request, Project $project, WorkAttachment $attachment): BinaryFileResponse|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless($attachment->project_id === $project->id, 404);
        $this->assertCanView($request, $project);

        return $this->download($attachment);
    }

    public function previewProject(Request $request, Project $project, WorkAttachment $attachment): BinaryFileResponse
    {
        abort_unless($attachment->project_id === $project->id, 404);
        $this->assertCanView($request, $project);

        return $this->preview($attachment);
    }

    public function deleteProject(Request $request, Project $project, WorkAttachment $attachment)
    {
        abort_unless($attachment->project_id === $project->id, 404);
        $this->assertCanDelete($request, $project, $attachment);
        $this->remove($attachment);

        return response()->noContent();
    }

    public function downloadTask(Request $request, Task $task, WorkAttachment $attachment): BinaryFileResponse|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless($attachment->task_id === $task->id, 404);
        $this->assertCanView($request, $task->project);

        return $this->download($attachment);
    }

    public function previewTask(Request $request, Task $task, WorkAttachment $attachment): BinaryFileResponse
    {
        abort_unless($attachment->task_id === $task->id, 404);
        $this->assertCanView($request, $task->project);

        return $this->preview($attachment);
    }

    public function deleteTask(Request $request, Task $task, WorkAttachment $attachment)
    {
        abort_unless($attachment->task_id === $task->id, 404);
        $this->assertCanDelete($request, $task->project, $attachment, $task);
        $this->remove($attachment);

        return response()->noContent();
    }

    private function validatedFile(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:' . implode(',', self::ALLOWED_MIMES), 'max:10240'],
        ]);

        return $data['file'];
    }

    private function saveAttachment($file, array $parent): WorkAttachment
    {
        $name = Str::of($file->getClientOriginalName())
            ->replace('\\', '/')
            ->afterLast('/')
            ->trim()
            ->replaceMatches('/[\x00-\x1F\x7F]/u', '')
            ->limit(255, '');
        $originalName = $name->isNotEmpty() ? $name->toString() : 'attachment';
        $directory = $parent['project_id']
            ? 'work-attachments/projects/' . $parent['project_id']
            : 'work-attachments/tasks/' . $parent['task_id'];
        $storagePath = $file->storeAs($directory, Str::uuid() . '.' . $file->extension(), 'local');
        if (!$storagePath) {
            abort(500, 'The attachment could not be saved.');
        }

        try {
            return WorkAttachment::create($parent + [
                'original_name' => $originalName,
                'storage_path' => $storagePath,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => $file->getSize(),
            ]);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($storagePath);
            throw $error;
        }
    }

    private function assertCanView(Request $request, Project $project): void
    {
        abort_unless(Project::visibleTo($request->user())->whereKey($project->id)->exists(), 403);
    }

    private function assertCanDelete(Request $request, Project $project, WorkAttachment $attachment, ?Task $task = null): void
    {
        $actor = $request->user();
        $canManage = $project->canWork($actor);
        $isUploader = $attachment->uploaded_by === $actor->id;

        if ($task) {
            $isUploader = $isUploader || $task->assignee_id === $actor->id;
        }

        abort_unless($canManage || ($isUploader && !$project->isLocked()), 403);
    }

    private function download(WorkAttachment $attachment): BinaryFileResponse|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($attachment->storage_path), 404);

        return Storage::disk('local')->download(
            $attachment->storage_path,
            $attachment->original_name,
            [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    private function preview(WorkAttachment $attachment): BinaryFileResponse
    {
        abort_unless(in_array($attachment->mime_type, self::PREVIEW_MIMES, true), 404);
        abort_unless(Storage::disk('local')->exists($attachment->storage_path), 404);

        $name = rawurlencode($attachment->original_name);
        return response()->file(Storage::disk('local')->path($attachment->storage_path), [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => "inline; filename*=UTF-8''{$name}",
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    private function remove(WorkAttachment $attachment): void
    {
        if (!Storage::disk('local')->delete($attachment->storage_path)) {
            abort(500, 'The attachment could not be removed from storage.');
        }

        $attachment->delete();
    }
}
