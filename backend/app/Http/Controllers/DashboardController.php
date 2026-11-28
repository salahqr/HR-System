<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Project;
use App\Models\Strike;
use App\Models\User;
use App\Models\Warning;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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
            ->groupBy(fn ($d) => Carbon::now('UTC')->setTimezone($d->timezone)->toDateString())
            ->each(function ($departments, $date) use (&$attendanceToday) {
                $rows = Attendance::whereDate('attendance.date', $date)
                    ->whereHas('user', fn ($u) => $u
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
        $leaveScope = fn ($q) => $q->where(fn ($w) => $w
            ->where('user_id', $request->user()->id)
            ->orWhereHas('user', fn ($u) => $u->whereIn('role', ['hr', 'employee'])));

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
            'projects' => [
                'open' => Project::whereNull('archived_at')
                    ->whereIn('status', ['not_started', 'in_progress', 'on_hold'])
                    ->count(),
                'in_progress' => Project::whereNull('archived_at')->where('status', 'in_progress')->count(),
            ],
        ]);
    }
}