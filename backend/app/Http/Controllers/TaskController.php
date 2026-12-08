<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function index(Request $request, Project $project)
    {
        abort_unless(Project::visibleTo($request->user())->whereKey($project->id)->exists(), 403);

        return response()->json(
            $project->tasks()
                ->whereNull('archived_at')
                ->with('assignee:id,name')
                ->when($request->status, fn ($q, $s) => $q->where('status', $s))
                ->when($request->assignee_id, fn ($q, $id) => $q->where('assignee_id', $id))
                ->latest()
                ->paginate(20)
        );
    }

    public function my(Request $request)
{
    return response()->json(
        Task::where('assignee_id', $request->user()->id)
            ->whereNull('archived_at')
            ->whereHas('project', fn ($q) => $q->whereNull('archived_at'))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->with('project:id,name')
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->paginate(20)
    );
}

    public function store(Request $request, Project $project)
    {
        abort_unless($project->canWork($request->user()), 403);
        abort_if($project->isLocked(), 422, 'Project is closed or archived');

        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'assignee_id' => ['required', 'uuid', 'exists:users,id'],
            'due_date'    => ['nullable', 'date'],
        ]);

        $this->assertTaskRules($project, $data['assignee_id'], $data['due_date'] ?? null);

        $task = $project->tasks()->create($data);

        return response()->json($task->load('assignee:id,name'), 201);
    }

    public function update(Request $request, Task $task)
    {
        $project = $task->project;

        abort_unless($project->canWork($request->user()), 403);
        abort_if($project->isLocked() || $task->archived_at, 422, 'Project or task is closed/archived');

        $data = $request->validate([
            'title'       => ['sometimes', 'string', 'max:255'],
            'assignee_id' => ['sometimes', 'uuid', 'exists:users,id'],
            'due_date'    => ['nullable', 'date'],
        ]);

        $this->assertTaskRules($project, $data['assignee_id'] ?? null, $data['due_date'] ?? null);

        $task->update($data);

        return response()->json($task->fresh('assignee:id,name'));
    }

    public function updateStatus(Request $request, Task $task)
    {
        $data = $request->validate(['status' => ['required', 'in:todo,in_progress,done']]);

        $user    = $request->user();
        $project = $task->project;

        abort_unless($task->assignee_id === $user->id || $project->canWork($user), 403);
        abort_if($project->isLocked() || $task->archived_at, 422, 'Project or task is closed/archived');

        $task->update(['status' => $data['status']]);

        return response()->json($task->fresh());
    }

    public function archive(Request $request, Task $task)
    {
        abort_unless($task->project->canWork($request->user()), 403);
        abort_if($task->archived_at, 422, 'Already archived');

        $task->update(['archived_at' => now()]);

        return response()->json($task->fresh());
    }

    private function assertTaskRules(Project $project, ?string $assigneeId, ?string $dueDate): void
    {
        if ($assigneeId) {
            abort_unless(
                $project->members()->where('users.id', $assigneeId)->exists(),
                422,
                'Assignee must be a project member'
            );
        }

        if ($dueDate) {
            $d = Carbon::parse($dueDate);
            abort_if($d->lt($project->start_date) || $d->gt($project->due_date), 422,
                'Task due date must be inside the project dates');
        }
    }
}