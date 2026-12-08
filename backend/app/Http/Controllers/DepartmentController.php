<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    /**
     * GET /departments
     * Admin and HR: list departments with pagination and filters.
     * ?all=1 returns every active department (id, name) without pagination,
     * for dropdown lists.
     */
    public function getDepartment(Request $request)
    {
        $user = $request->user();
        $isDepartmentHead = $user->role === 'employee'
            && $user->headedDepartments()->exists();

        if (!$isDepartmentHead) {
            $this->authorizeRoles($request, ['admin', 'hr']);
        }

        $request->validate([
            'name' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'nullable', 'in:active,archived,all'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        if ($request->boolean('all')) {
            $departments = Department::query()->whereNull('archived_at');
            if ($isDepartmentHead) {
                $departments->where('head_id', $user->id);
            }

            return response()->json($departments->orderBy('name')->get(['id', 'name']));
        }

        $query = Department::query()
            ->with('head:id,name')
            ->withCount('users');

        if ($isDepartmentHead) {
            $query->where('head_id', $user->id);
        }

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        // Default: active departments only.
        $status = $request->input('status') ?: 'active';

        if ($status === 'active') {
            $query->whereNull('archived_at');
        } elseif ($status === 'archived') {
            $query->whereNotNull('archived_at');
        }

        return response()->json(
            $query->paginate($request->integer('per_page', 10))->withQueryString()
        );
    }

    public function getSpecificDepartment(
        Request $request,
        Department $department
    ) {
        $user = $request->user();
        $canManageDepartments = in_array($user->role, ['admin', 'hr'], true);
        $isOwnHeadedDepartment = $user->role === 'employee'
            && $department->head_id === $user->id;

        abort_unless($canManageDepartments || $isOwnHeadedDepartment, 403, 'Forbidden.');

        $department->load('head:id,name');
        $department->loadCount('users');

        return response()->json($department);
    }

    public function getMyDepartment(Request $request)
    {
        $user = $request->user();

        abort_unless($user, 401, 'Unauthenticated.');

        $department = $user->department()
            ->with('head:id,name')
            ->first();

        if (!$department) {
            return response()->json([
                'message' => 'You are not assigned to a department.'
            ], 404);
        }

        // warnings_per_strike / strike_amount are company-wide static values
        // set by the Admin, so they are not returned from here anymore.
        return response()->json([
            'name' => $department->name,
            'head_name' => $department->head?->name,
            'work_start_time' => $department->work_start_time,
            'grace_period_minutes' => $department->grace_period_minutes,
            'working_days' => $department->working_days,
        ]);
    }

    public function createDepartment(Request $request)
    {
        $this->authorizeRoles($request, ['admin']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:departments,name'],

            'head_id' => [
                'nullable',
                'uuid',
                Rule::exists('users', 'id')->whereNull('archived_at'),
            ],

            'work_start_time' => ['required', 'date_format:H:i'],
            'grace_period_minutes' => ['required', 'integer', 'min:0'],

            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['string', Rule::in($this->weekDays())],

            'timezone' => ['required', 'timezone'],
        ]);

        // Department heads are separate from department membership. Selecting a
        // head never changes the selected person's own department assignment.
        $department = Department::create($validated);

        return response()->json([
            'message' => 'Department created successfully.',
            'department' => $department->load('head:id,name'),
        ], 201);
    }

    public function updateDepartment(
        Request $request,
        Department $department
    ) {
        $user = $request->user();

        abort_unless($user, 401, 'Unauthenticated.');

        $isAdmin = $user->role === 'admin';
        $isHR = $user->role === 'hr';
        $isHeadOfThisDepartment = $user->role === 'employee'
            && (string) $department->head_id === (string) $user->id;

        abort_unless($isAdmin || $isHR || $isHeadOfThisDepartment, 403, 'Forbidden.');

        // Admin: everything. HR: only who the head is. Department heads:
        // only the name and work schedule of their own department.
        if ($isAdmin) {
            $allowedFields = [
                'name',
                'head_id',
                'work_start_time',
                'grace_period_minutes',
                'working_days',
                'timezone',
                'is_active',
            ];
        } elseif ($isHR) {
            $allowedFields = ['head_id'];
        } else {
            $allowedFields = [
                'name',
                'work_start_time',
                'grace_period_minutes',
                'working_days',
                'timezone',
            ];
        }

        $rules = [
            'name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('departments', 'name')->ignore($department->id),
            ],

            'head_id' => [
                'sometimes',
                'nullable',
                'uuid',
                Rule::exists('users', 'id')->whereNull('archived_at'),
            ],

            'work_start_time' => ['sometimes', 'date_format:H:i'],
            'grace_period_minutes' => ['sometimes', 'integer', 'min:0'],

            'working_days' => ['sometimes', 'array', 'min:1'],
            'working_days.*' => ['string', Rule::in($this->weekDays())],

            'timezone' => ['sometimes', 'timezone'],

            'is_active' => ['sometimes', 'boolean'],
        ];

        // Reject fields this role is not allowed to send.
        $sentFields = array_keys($request->only(array_keys($rules)));
        $forbiddenFields = array_values(array_diff($sentFields, $allowedFields));

        if (!empty($forbiddenFields)) {
            return response()->json([
                'message' => 'You are not allowed to change: ' . implode(', ', $forbiddenFields) . '.',
                'forbidden_fields' => $forbiddenFields,
            ], 403);
        }

        $validated = $request->validate(
            array_intersect_key($rules, array_flip($allowedFields))
        );

        // Archiving rules.
        $archiving = array_key_exists('is_active', $validated)
            && $validated['is_active'] === false
            && $department->archived_at === null;

        if ($archiving) {
            $activeUsers = $department->users()
                ->whereNull('archived_at')
                ->count();

            if ($activeUsers > 0) {
                return response()->json([
                    'message' => 'Move or archive the active users of this department before archiving it.',
                ], 422);
            }
        }

        DB::transaction(function () use ($department, $validated, $archiving) {

            if (array_key_exists('is_active', $validated)) {
                $department->archived_at = $validated['is_active']
                    ? null
                    : ($department->archived_at ?? now());

                unset($validated['is_active']);
            }

            // An archived department has no head.
            if ($archiving) {
                $validated['head_id'] = null;
            }

            $department->fill($validated);
            $department->save();
        });

        return response()->json([
            'message' => 'Department updated successfully.',
            'department' => $department->fresh()->load('head:id,name'),
        ]);
    }

    private function weekDays(): array
    {
        return [
            'mon',
            'tue',
            'wed',
            'thu',
            'fri',
            'sat',
            'sun',
        ];
    }

    private function authorizeRoles(
        Request $request,
        array $roles
    ): void {
        $user = $request->user();

        abort_unless($user, 401, 'Unauthenticated.');

        abort_unless(
            in_array($user->role, $roles, true),
            403,
            'You do not have permission to perform this action.'
        );
    }
}