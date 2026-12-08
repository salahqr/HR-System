<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $projects = Project::visibleTo($user)
            ->with(['lead:id,name', 'departments:id,name'])
            ->withCount([
                'members',
                'tasks as open_tasks_count' => fn ($q) => $q->whereNull('archived_at')->where('status', '!=', 'done'),
            ])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->department_id, fn ($q, $id) =>
                $q->whereHas('departments', fn ($d) => $d->where('departments.id', $id)))
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when(
                $request->boolean('archived') && $user->isHrOrAbove(),
                fn ($q) => $q->whereNotNull('archived_at'),
                fn ($q) => $q->whereNull('archived_at')
            )
            ->latest()
            ->paginate(20);

        return response()->json($projects);
    }

    public function my(Request $request)
{
    $user = $request->user();
    $headedDepartmentIds = $user->headedDepartments()->pluck('departments.id');
    $projects = Project::whereNull('archived_at')
            ->where(fn ($q) => $q->where('lead_id', $user->id)
                ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id))
                ->orWhereHas('departments', fn ($d) => $d->whereIn('departments.id', $headedDepartmentIds)))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->boolean('active'), fn ($q) =>
                $q->whereIn('status', ['not_started', 'in_progress']))
            ->with(['lead:id,name', 'departments:id,name'])
            ->withCount([
                'tasks as tasks_total' => fn ($q) => $q->whereNull('archived_at'),
                'tasks as tasks_done'  => fn ($q) => $q->whereNull('archived_at')->where('status', 'done'),
            ])
            ->latest()
            ->paginate(20);

    $projects->getCollection()->transform(function (Project $project) use ($user) {
        $project->setAttribute('can_work', $project->canWork($user));
        $project->setAttribute('can_manage', $project->canManage($user));
        return $project;
    });

    return response()->json($projects);
}

    public function show(Request $request, Project $project)
    {
        abort_unless(Project::visibleTo($request->user())->whereKey($project->id)->exists(), 403);

        $project->load([
            'lead:id,name',
            'departments:id,name',
            'members:id,name',
            'attachments.uploader:id,name',
            'tasks' => fn ($q) => $q->whereNull('archived_at')
                ->with(['assignee:id,name', 'attachments.uploader:id,name']),
        ]);
        $project->setAttribute('can_work', $project->canWork($request->user()));
        $project->setAttribute('can_manage', $project->canManage($request->user()));

        return response()->json($project);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'description'      => ['nullable', 'string'],
            'lead_id'          => ['required', 'uuid', 'exists:users,id'],
            'start_date'       => ['required', 'date'],
            'due_date'         => ['required', 'date', 'after_or_equal:start_date'],
            'department_ids'   => ['required', 'array', 'min:1'],
            'department_ids.*' => ['uuid', 'exists:departments,id'],
            'member_ids'       => ['nullable', 'array'],
            'member_ids.*'     => ['uuid', 'exists:users,id'],
        ]);

        $user = $request->user();
        $this->assertCanCreateProjectsInDepartments($user, $data['department_ids']);

        $headedDepartments = $user->headedDepartments()->pluck('id');
        $isCreatingOutsideHeadedDepartments = collect($data['department_ids'])
            ->diff($headedDepartments)
            ->isNotEmpty();
        if (
            !$user->isHrOrAbove() &&
            $isCreatingOutsideHeadedDepartments &&
            $data['lead_id'] !== $user->id
        ) {
            abort(403, 'Project managers must lead projects they create outside their own departments.');
        }

        $memberIds = collect($data['member_ids'] ?? [])->push($data['lead_id'])->unique()->values();
        $this->assertInDepartments($memberIds, $data['department_ids']);

        $project = DB::transaction(function () use ($data, $memberIds) {
            $project = Project::create(collect($data)->only(
                ['name', 'description', 'lead_id', 'start_date', 'due_date']
            )->all());

            $project->departments()->sync($data['department_ids']);
            $project->members()->sync($memberIds->all());

            return $project;
        });

        return response()->json($project->load(['lead:id,name', 'departments:id,name', 'members:id,name']), 201);
    }

    public function update(Request $request, Project $project)
    {
        $user = $request->user();

        abort_unless($project->canManage($user), 403);
        abort_if($project->archived_at, 422, 'Project is archived');

        $data = $request->validate([
            'name'             => ['sometimes', 'string', 'max:255'],
            'description'      => ['nullable', 'string'],
            'lead_id'          => ['sometimes', 'uuid', 'exists:users,id'],
            'start_date'       => ['sometimes', 'date'],
            'due_date'         => ['sometimes', 'date'],
            'department_ids'   => ['sometimes', 'array', 'min:1'],
            'department_ids.*' => ['uuid', 'exists:departments,id'],
        ]);

        $start = Carbon::parse($data['start_date'] ?? $project->start_date);
        $due   = Carbon::parse($data['due_date'] ?? $project->due_date);
        abort_if($due->lt($start), 422, 'Due date must be on or after the start date');

        $deptIds = $data['department_ids'] ?? $project->departments()->pluck('departments.id')->all();
        $leadId  = $data['lead_id'] ?? $project->lead_id;

        if (isset($data['department_ids']) || isset($data['lead_id'])) {
            $this->assertCanManageDepartments($user, $deptIds);

            $memberIds = $project->members()->pluck('users.id')->push($leadId)->unique()->values();
            $this->assertInDepartments($memberIds, $deptIds);
        }

        DB::transaction(function () use ($project, $data, $leadId) {
            $project->update(collect($data)->except('department_ids')->all());

            if (isset($data['department_ids'])) {
                $project->departments()->sync($data['department_ids']);
            }

            $project->members()->syncWithoutDetaching([$leadId]); // lead is always a member
        });

        return response()->json($project->fresh(['lead:id,name', 'departments:id,name']));
    }

    public function updateStatus(Request $request, Project $project)
    {
        $data = $request->validate([
            'status' => ['required', 'in:not_started,in_progress,on_hold,completed,cancelled'],
        ]);

        $user = $request->user();

        abort_unless($project->canWork($user), 403);
        abort_if($project->archived_at, 422, 'Project is archived');
        abort_if($project->isFinished() && ! $user->isHrOrAbove(), 403, 'Only HR can reopen a finished project');

        if ($data['status'] === 'completed') {
            $hasOpenTasks = $project->tasks()->whereNull('archived_at')->where('status', '!=', 'done')->exists();
            abort_if($hasOpenTasks, 422, 'Finish or archive all open tasks first');
        }

        $project->update(['status' => $data['status']]);

        return response()->json($project->fresh());
    }

    public function archive(Request $request, Project $project)
    {
        abort_unless($project->canManage($request->user()), 403);
        abort_if($project->archived_at, 422, 'Already archived');

        $project->update(['archived_at' => now()]);

        return response()->json($project->fresh());
    }

    public function restore(Request $request, Project $project)
    {
        abort_unless($request->user()->isHrOrAbove(), 403);
        abort_if(! $project->archived_at, 422, 'Project is not archived');

        $project->update(['archived_at' => null]);

        return response()->json($project->fresh());
    }

    public function addMember(Request $request, Project $project)
    {
        $data = $request->validate(['user_id' => ['required', 'uuid', 'exists:users,id']]);

        abort_unless($project->canWork($request->user()), 403);
        abort_if($project->isLocked(), 422, 'Project is closed or archived');

        $this->assertInDepartments(
            collect([$data['user_id']]),
            $project->departments()->pluck('departments.id')->all()
        );

        $project->members()->syncWithoutDetaching([$data['user_id']]);

        return response()->json($project->members()->get(['users.id', 'users.name']));
    }

    public function removeMember(Request $request, Project $project, User $user)
    {
        abort_unless($project->canWork($request->user()), 403);
        abort_if($project->isLocked(), 422, 'Project is closed or archived');
        abort_if($user->id === $project->lead_id, 422, 'Cannot remove the lead. Change the lead first');

        $hasOpenTasks = $project->tasks()
            ->where('assignee_id', $user->id)
            ->whereNull('archived_at')
            ->where('status', '!=', 'done')
            ->exists();
        abort_if($hasOpenTasks, 422, 'Reassign this member\'s open tasks first');

        $project->members()->detach($user->id);

        return response()->noContent();
    }

    // HR+ always; a department head only when ALL the departments are theirs
    private function assertCanManageDepartments(User $user, array $deptIds): void
    {
        if ($user->isHrOrAbove()) return;

        $headed = $user->headedDepartments()->pluck('id');
        abort_if(
            $headed->isEmpty() || collect($deptIds)->diff($headed)->isNotEmpty(),
            403,
            'You can only manage projects of departments you head'
        );
    }

    // HR+, department heads, and project leads may create projects only in departments they manage.
    private function assertCanCreateProjectsInDepartments(User $user, array $deptIds): void
    {
        if ($user->isHrOrAbove()) {
            return;
        }

        $headedDepartmentIds = $user->headedDepartments()->pluck('departments.id');
        $ledProjectDepartmentIds = DB::table('project_departments')
            ->join('projects', 'projects.id', '=', 'project_departments.project_id')
            ->join('departments', 'departments.id', '=', 'project_departments.department_id')
            ->where('projects.lead_id', $user->id)
            ->whereNull('projects.archived_at')
            ->whereNull('departments.archived_at')
            ->pluck('departments.id');
        $allowedDepartmentIds = $headedDepartmentIds
            ->merge($ledProjectDepartmentIds)
            ->unique();

        abort_if(
            $allowedDepartmentIds->isEmpty() ||
            collect($deptIds)->diff($allowedDepartmentIds)->isNotEmpty(),
            403,
            'You can only create projects in departments you head or already manage.'
        );
    }

    // every user must be active and belong to one of the departments
    private function assertInDepartments(Collection $userIds, array $deptIds): void
    {
        $count = User::whereIn('id', $userIds)
            ->whereIn('department_id', $deptIds)
            ->whereNull('archived_at')
            ->count();

        abort_if($count !== $userIds->count(), 422, 'Lead and members must be active users of the project departments');
    }
}