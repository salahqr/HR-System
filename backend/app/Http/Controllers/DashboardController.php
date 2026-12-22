<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Strike;
use App\Models\User;
use App\Models\Warning;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const STATUSES = ['present', 'late', 'absent', 'on_leave', 'incomplete'];

    public function admin(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Admins only.');

        // Active users per role.
        $roles = User::whereNull('archived_at')
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        // Today's attendance. "Today" depends on each department's timezone,
        // so group departments by their local date and run one query per date.
        $attendanceToday = array_fill_keys(self::STATUSES, 0);

        Department::whereNull('archived_at')
            ->get(['id', 'timezone'])
            ->groupBy(fn($d) => Carbon::now('UTC')->setTimezone($d->timezone)->toDateString())
            ->each(function ($departments, $date) use (&$attendanceToday) {
                $rows = Attendance::whereDate('attendance.date', $date)
                    ->whereHas('user', fn($u) => $u
                        ->whereNull('archived_at')
                        ->whereIn('department_id', $departments->pluck('id')))
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status');

                foreach ($rows as $status => $total) {
                    $attendanceToday[$status] = ($attendanceToday[$status] ?? 0) + $total;
                }
            });

        // Same scope as LeaveRequestController@index for an admin:
        // the admin's own requests plus HR and employee requests.
        $leaveScope = fn($q) => $q->where(fn($w) => $w
            ->where('user_id', $request->user()->id)
            ->orWhereHas('user', fn($u) => $u->whereIn('role', ['hr', 'employee'])));

        $pendingLeave = LeaveRequest::where('status', 'pending')->tap($leaveScope);

        return response()->json([
            'users' => [
                'total' => $roles->sum(),
                'by_role' => $roles,
                'face_not_enrolled' => User::whereNull('archived_at')
                    ->whereNull('face_enrolled_at')
                    ->count(),
            ],
            'departments' => [
                'active' => Department::whereNull('archived_at')->count(),
                'without_head' => Department::whereNull('archived_at')->whereNull('head_id')->count(),
            ],
            'attendance_today' => $attendanceToday,
            'leave' => [
                'pending' => (clone $pendingLeave)->count(),
                'recent_pending' => (clone $pendingLeave)
                    ->with('user:id,name,role')
                    ->latest()
                    ->limit(5)
                    ->get(),
            ],
            'discipline' => [
                'active_warnings' => Warning::whereNull('revoked_at')->whereNull('strike_id')->count(),
                'active_strikes' => Strike::whereNull('revoked_at')->count(),
                'recent_strikes' => Strike::with('user:id,name')
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'user_id', 'reason', 'is_automatic', 'revoked_at', 'created_at']),
            ],
        ]);
    }

    public function hrSummary(Request $request): JsonResponse
    {
        $hr = $request->user();
        abort_unless(in_array($hr?->role, ['admin', 'hr'], true), 403, 'HR or admin access required.');

        $today = now()->toDateString();
        $from  = now()->subDays(6)->toDateString();

        // One scope used by every number below.
        $visibleUsers = fn($query) => $query
            ->whereNull('archived_at')
            ->where(function ($scope) use ($hr) {
                if ($hr->role === 'admin') {
                    $scope->whereIn('role', ['employee', 'hr', 'admin']);
                    return;
                }

                $scope->where('role', 'employee');

                if ($hr->is_supervisor) {
                    $scope->orWhereIn('role', ['hr', 'admin']);
                } else {
                    $scope->orWhere(fn($q) => $q->whereKey($hr->id));
                }
            });

        // One query for the whole week. Today is the last day of the trend.
        $byDate = Attendance::query()
            ->whereBetween('date', [$from, $today])
            ->whereHas('user', $visibleUsers)
            ->selectRaw('date, status, COUNT(*) as total')
            ->groupBy('date', 'status')
            ->get()
            ->groupBy(fn($row) => Carbon::parse($row->date)->toDateString());

        // Fill every day, so days without records show as zeros.
        $trend = collect(range(6, 0))->map(function ($daysAgo) use ($byDate) {
            $date   = now()->subDays($daysAgo)->toDateString();
            $counts = ($byDate[$date] ?? collect())->pluck('total', 'status');

            return [
                'date'    => $date,
                'present' => (int) ($counts['present'] ?? 0),
                'late'    => (int) ($counts['late'] ?? 0),
                'absent'  => (int) ($counts['absent'] ?? 0),
            ];
        })->values();

        $todayRow = $trend->last();

        return response()->json([
            'headcount' => User::query()->where($visibleUsers)->count(),
            'today' => [
                'present'  => $todayRow['present'],
                'late'     => $todayRow['late'],
                'absent'   => $todayRow['absent'],
                'on_leave' => LeaveRequest::whereHas('user', $visibleUsers)
                    ->where('status', 'approved')
                    ->whereDate('start_date', '<=', $today)
                    ->whereDate('end_date', '>=', $today)
                    ->count(),
            ],
            'discipline' => [
                'warnings' => Warning::whereNull('revoked_at')->whereHas('user', $visibleUsers)->count(),
                'strikes'  => Strike::whereNull('revoked_at')->whereHas('user', $visibleUsers)->count(),
            ],
            'trend' => $trend,
        ]);
    }


    public function employee(Request $request): JsonResponse
    {
        $user = $request->user();
        // HR is allowed too, so HR can open their personal employee view.
        abort_unless(
            in_array($user?->role, ['employee', 'hr', 'admin'], true),
            403,
            'Employee, HR or admin access required.'
        );

        // Use the department timezone, same idea as admin()
        $tz    = $user->department?->timezone ?? config('app.timezone');
        $now   = Carbon::now($tz);
        $today = $now->toDateString();

        // ---- Period for the attendance summary ----
        $period = $request->query('period', 'month');
        [$from, $to] = match ($period) {
            'last_month'   => [
                $now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            'three_months' => [
                $now->copy()->subMonthsNoOverflow(2)->startOfMonth()->toDateString(),
                $today,
            ],
            default        => [$now->copy()->startOfMonth()->toDateString(), $today],
        };

        // ---- Attendance ----
        $todayRow = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first(['status', 'come_in', 'get_out']);

        $counts = Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$from, $to])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $workingDays = $counts->except('on_leave')->sum();

        // ---- Leave balance (approved requests this year) ----
        $usedByType = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereYear('start_date', $now->year)
            ->selectRaw('leave_type, SUM(amount) as used')
            ->groupBy('leave_type')
            ->pluck('used', 'leave_type');

        $pendingByType = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'pending')
            ->whereYear('start_date', $now->year)
            ->selectRaw('leave_type, SUM(amount) as pending')
            ->groupBy('leave_type')
            ->pluck('pending', 'leave_type');

        return response()->json([
            'attendance' => [
                'today' => $todayRow,
                'summary' => [
                    'working_days' => (int) $workingDays,
                    'counts' => [
                        'present' => (int) ($counts['present'] ?? 0),
                        'late'    => (int) ($counts['late'] ?? 0),
                        'absent'  => (int) ($counts['absent'] ?? 0),
                    ],
                ],
            ],
            'leave_balance' => [
                'medical_allowance' => (float) $user->medical_allowance,
                'medical_used'      => (float) ($usedByType['medical'] ?? 0),
                'medical_pending'   => (float) ($pendingByType['medical'] ?? 0),
                'normal_allowance'  => (float) $user->normal_allowance,
                'normal_used'       => (float) ($usedByType['normal'] ?? 0),
                'normal_pending'    => (float) ($pendingByType['normal'] ?? 0),
            ],
            'open_warnings' => Warning::where('user_id', $user->id)
                ->whereNull('revoked_at')->whereNull('strike_id')->count(),
            'open_strikes' => Strike::where('user_id', $user->id)
                ->whereNull('revoked_at')->count(),
            'recent_leave_requests' => LeaveRequest::where('user_id', $user->id)
                ->latest()
                ->limit(3)
                ->get([
                    'id',
                    'leave_type',
                    'leave_kind',
                    'start_date',
                    'end_date',
                    'amount',
                    'status',
                    'created_at'
                ]),
        ]);
    }

    public function employeeAccess(Request $request): JsonResponse
{
    $user = $request->user();
    abort_unless(in_array($user?->role, ['employee', 'hr'], true), 403, 'Personal workspace only.');

    $headedDepartments = $user->headedDepartments()
        ->orderBy('name')
        ->get(['id', 'name']);

    $projectDepartmentIds = DB::table('project_departments')
        ->join('projects', 'projects.id', '=', 'project_departments.project_id')
        ->join('departments', 'departments.id', '=', 'project_departments.department_id')
        ->where('projects.lead_id', $user->id)
        ->whereNull('projects.archived_at')
        ->whereNull('departments.archived_at')
        ->pluck('departments.id');

    $creationDepartmentIds = $headedDepartments->pluck('id')
        ->merge($projectDepartmentIds)
        ->unique()
        ->values();

    return response()->json([
        'is_department_head' => $headedDepartments->isNotEmpty(),
        'is_project_lead' => $user->ledProjects()->exists(),
        'headed_departments' => $headedDepartments,
        'project_creation_departments' => Department::whereIn('id', $creationDepartmentIds)
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get(['id', 'name']),
    ]);
}
}
