<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\AccountNotificationService;
use App\Services\FaceRecognitionService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    private const STATUSES = ['present', 'late', 'absent', 'on_leave', 'incomplete'];

    private function canView(User $current, User $target): bool
    {
        if ($current->id === $target->id) {
            return true;
        }

        return match ($current->role) {
            'admin' => true,
            'hr' => $current->is_supervisor || $target->role === 'employee',
            default => false,
        };
    }

    private function canManage(User $current, User $target): bool
    {
        return match ($current->role) {
            'admin' => $target->role !== 'admin',
            'hr' => $current->is_supervisor || $target->role === 'employee',
            default => false,
        };
    }

    private function applyScope($query, User $current)
    {
        if ($current->role === 'employee') {
            return $query->where('attendance.user_id', $current->id);
        }

        if ($current->role === 'hr' && !$current->is_supervisor) {
            return $query->where(function ($q) use ($current) {
                $q->where('attendance.user_id', $current->id)
                    ->orWhereHas('user', fn($u) => $u->where('role', 'employee'));
            });
        }

        return $query;
    }

    private function statusForCheckIn(Department $department, Carbon $when): string
    {
        $tz = $department->timezone;
        $localDate = $when->copy()->setTimezone($tz)->toDateString();

        $limit = Carbon::parse($localDate . ' ' . $department->work_start_time, $tz)
            ->addMinutes((int) $department->grace_period_minutes);

        return $when->greaterThan($limit) ? 'late' : 'present';
    }

    /* ------------------------------------------------------------------ */
    /* Lists                                                               */
    /* ------------------------------------------------------------------ */

    public function getAttendance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'userId' => ['sometimes', 'nullable', 'uuid', 'exists:users,id'],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'date' => ['sometimes', 'nullable', 'date'],
            'from' => ['sometimes', 'nullable', 'date'],
            'to' => ['sometimes', 'nullable', 'date', 'after_or_equal:from'],
            'status' => ['sometimes', 'nullable', Rule::in(self::STATUSES)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        // The department name is loaded too, so the Attendance page can show it without extra calls.
        $query = Attendance::query()->with(['user:id,name,department_id', 'user.department:id,name']);

        $this->applyScope($query, $request->user());

        $attendances = $query
            ->when($validated['userId'] ?? null, fn($q, $id) => $q->where('attendance.user_id', $id))
            ->when(
                $validated['name'] ?? null,
                fn($q, $name) =>
                $q->whereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$name}%"))
            )
            ->when($validated['date'] ?? null, fn($q, $date) => $q->whereDate('attendance.date', $date))
            ->when($validated['from'] ?? null, fn($q, $from) => $q->whereDate('attendance.date', '>=', $from))
            ->when($validated['to'] ?? null, fn($q, $to) => $q->whereDate('attendance.date', '<=', $to))
            ->when($validated['status'] ?? null, fn($q, $status) => $q->where('attendance.status', $status))
            ->orderByDesc('attendance.date')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json($attendances);
    }

    public function getUserAttendance(Request $request, User $user): JsonResponse
    {
        if (!$this->canView($request->user(), $user)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'month' => ['sometimes', 'nullable', 'date_format:Y-m'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $base = Attendance::where('user_id', $user->id);

        if (!empty($validated['month'])) {
            $start = Carbon::createFromFormat('Y-m', $validated['month'])->startOfMonth();
            $base->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
        }

        $counts = (clone $base)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $timeRows = (clone $base)
            ->whereNotNull('come_in')
            ->whereNotNull('get_out')
            ->get(['come_in', 'get_out', 'break_minutes']);

        // Calculate duration in PHP so this endpoint works on both SQLite
        // development databases and MySQL production databases.
        $span = (int) $timeRows->sum(
            fn(Attendance $row) => max(0, $row->come_in->diffInMinutes($row->get_out))
        );
        $breaks = (int) $timeRows->sum('break_minutes');

        return response()->json([
            'summary' => [
                'days' => $counts,
                'break_minutes' => $breaks,
                'worked_minutes' => max(0, $span - $breaks),
            ],
            'attendance' => $base->orderByDesc('date')
                ->paginate($validated['per_page'] ?? 10)
                ->withQueryString(),
        ]);
    }

    public function getMyToday(Request $request): JsonResponse
    {
        $user = $request->user();
        $department = $user->department;

        if (!$department) {
            return response()->json(['message' => 'You are not assigned to a department.'], 404);
        }

        $today = Carbon::now('UTC')->setTimezone($department->timezone)->toDateString();

        $row = Attendance::where('user_id', $user->id)->whereDate('date', $today)->first();

        return response()->json(['date' => $today, 'attendance' => $row]);
    }

    /* ------------------------------------------------------------------ */
    /* Face recognition                                                    */
    /* ------------------------------------------------------------------ */

    public function enrollFace(
        Request $request,
        User $user,
        FaceRecognitionService $faceRecognition
    ): JsonResponse {
        $current = $request->user();

        if (!($current->id === $user->id || $this->canManage($current, $user))) {
            return response()->json(['message' => 'You are not authorized to enroll this user.'], 403);
        }

        if ($user->archived_at !== null) {
            return response()->json(['message' => 'An archived user cannot be enrolled.'], 422);
        }

        if ($user->face_enrolled_at !== null) {
            return response()->json([
                'message' => 'Face attendance is already enrolled. Ask an administrator to reset it before enrolling again.',
            ], 409);
        }

        $validated = $request->validate([
            'frames' => ['required', 'array', 'size:5'],
            'frames.*' => [
                'required',
                'string',
                'max:1400000',
                'regex:/^data:image\/jpeg;base64,[A-Za-z0-9+\/=]+$/',
            ],
        ]);

        if (!config('services.face.url') || !config('services.face.token')) {
            return response()->json(['message' => 'The face recognition service is not configured.'], 503);
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders(['X-Face-Secret' => config('services.face.token')])
                ->post(rtrim(config('services.face.url'), '/') . '/enroll', [
                    'user_id' => $user->id,
                    'frames' => $validated['frames'],
                ]);
        } catch (ConnectionException $e) {
            return response()->json(['message' => 'The face recognition service is not reachable.'], 503);
        }

        if (!$response->successful()) {
            return response()->json([
                'message' => $response->json('detail') ?? $response->json('message') ?? 'Could not complete face enrollment.',
            ], $response->status() >= 500 ? 503 : 422);
        }

        // Python no longer calls back. Laravel marks the enrollment itself.
        $faceRecognition->process([
            'status' => 'enrolled',
            'user_id' => $user->id,
        ]);

        return response()->json([
            'message' => 'Face enrollment completed.',
            'status' => 'enrolled',
        ]);
    }

    public function scanPublic(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'frames' => ['required', 'array', 'size:5'],
            'frames.*' => [
                'required',
                'string',
                'max:1400000',
                'regex:/^data:image\/jpeg;base64,[A-Za-z0-9+\/=]+$/',
            ],
        ]);

        if (!config('services.face.url') || !config('services.face.token')) {
            return response()->json([
                'message' => 'Face attendance is not configured. Please sign in with your work account.',
            ], 503);
        }

        try {
            $response = Http::connectTimeout(5)
                ->timeout(90)
                ->withHeaders([
                    'X-Face-Secret' => config('services.face.token'),
                ])
                ->post(rtrim(config('services.face.url'), '/') . '/recognize', [
                    'frames' => $validated['frames'],
                ]);
        } catch (ConnectionException $e) {
            return response()->json([
                'message' => 'The face attendance service is not reachable. Please use password sign-in.',
            ], 503);
        }

        if (!$response->successful()) {
            return response()->json([
                'message' => $response->json('detail') ?? $response->json('message') ?? 'The face scan could not be completed.',
            ], $response->status() >= 500 ? 503 : 422);
        }

        $result = $response->json();
        if (($result['status'] ?? null) !== 'recognized') {
            return response()->json([
                'status' => $result['status'] ?? 'not_recognized',
                'message' => 'We could not match that face to an enrolled employee. Please try again or sign in with your work account.',
            ]);
        }

        // Python only identifies the person. Laravel records the attendance itself.
        $attendance = $this->recordScan($result['user_id'], $result['recognized_at'] ?? null);
        $action = (string) ($attendance['result'] ?? '');
        $message = match (true) {
            $action === 'check_in' => 'Check-in recorded for today.',
            $action === 'check_out' => 'Check-out recorded for today.',
            $action === 'back_from_break' => 'Break return recorded for today.',
            str_starts_with($action, 'ignored') => 'No attendance change was made. ' . trim(substr($action, strlen('ignored:'))),
            default => 'Attendance scan processed.',
        };

        return response()->json([
            'status' => 'recognized',
            'name' => $attendance['user']['name'] ?? null,
            'result' => $action ?: null,
            'message' => $message,
        ]);
    }

    public function recognize(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'uuid'],
            'recognized_at' => ['sometimes', 'date'],
        ]);

        return response()->json(
            $this->recordScan($validated['user_id'], $validated['recognized_at'] ?? null)
        );
    }

    private function recordScan(string $userId, ?string $recognizedAt): array
    {
        $user = User::with('department')->find($userId);

        if (!$user || $user->archived_at !== null || !$user->department) {
            return ['result' => 'ignored: unknown, archived or no department'];
        }

        $department = $user->department;
        $now = $recognizedAt
            ? Carbon::parse($recognizedAt)->utc()
            : Carbon::now('UTC');
        $local = $now->copy()->setTimezone($department->timezone);

        if (Holiday::isActiveOn($local->toDateString())) {
            return ['result' => 'ignored: company holiday'];
        }

        $workingDays = array_map('strtolower', (array) ($department->working_days ?? []));

        if (!in_array(strtolower($local->format('D')), $workingDays, true)) {
            return ['result' => 'ignored: not a working day'];
        }

        $earlyLeave = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->where('leave_kind', 'early')
            ->whereDate('start_date', $local->toDateString())
            ->first(['leave_time']);
        $earlyLeaveCutoff = $earlyLeave
            ? Carbon::parse($local->toDateString() . ' ' . $earlyLeave->leave_time, $department->timezone)
            : null;

        $result = DB::transaction(function () use ($user, $department, $now, $local, $earlyLeaveCutoff) {

            // Create the row if the scheduled job missed this user. firstOrCreate plus the
            // unique index (user_id, date) means two scans at once cannot make two rows.
            $row = Attendance::firstOrCreate(
                ['user_id' => $user->id, 'date' => $local->toDateString()],
                ['status' => 'absent']
            );

            // Then lock the row so two quick scans cannot both change it.
            $attendance = Attendance::whereKey($row->getKey())->lockForUpdate()->first();

            if ($attendance->status === 'on_leave') {
                return 'ignored: user is on leave';
            }

            if ($attendance->last_scan_at !== null) {
                $lastScan = Carbon::parse($attendance->last_scan_at);

                if (abs($lastScan->diffInSeconds($now)) < 60) {
                    return 'ignored: duplicate scan';
                }
            }

            // After the approved departure time, a later scan must not look like
            // a new check-in or the start of another break.
            if ($earlyLeaveCutoff && $local->greaterThanOrEqualTo($earlyLeaveCutoff)
                && ($attendance->come_in === null || $attendance->get_out !== null)) {
                return 'ignored: approved early leave';
            }

            if ($attendance->come_in === null) {
                $attendance->come_in = $now;
                $attendance->status = $this->statusForCheckIn($department, $now);
                $action = 'check_in';
            } elseif ($attendance->get_out === null) {
                $attendance->get_out = $now;
                $action = 'check_out';
            } else {
                // Was out, seen again: the gap is a break.
                $attendance->break_minutes = (int) $attendance->break_minutes
                    + (int) abs($attendance->get_out->diffInMinutes($now));
                $attendance->get_out = null;
                $action = 'back_from_break';
            }

            $attendance->verification_method = 'face';
            $attendance->last_scan_at = $now;
            $attendance->save();

            return $action;
        });

        logger()->info('Face attendance recognition completed', [
            'user_id' => $user->id,
            'result' => $result,
        ]);

        return [
            'result' => $result,
            'user' => ['id' => $user->id, 'name' => $user->name],
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Manual edit                                                         */
    /* ------------------------------------------------------------------ */

    public function updateManual(Request $request, Attendance $attendance): JsonResponse
    {
        $current = $request->user();
        $target = $attendance->user()->with('department')->first();

        if ($current->id === $target->id) {
            return response()->json(['message' => 'You cannot edit your own attendance.'], 403);
        }

        if (!$this->canManage($current, $target)) {
            return response()->json(['message' => 'You are not authorized to edit this attendance.'], 403);
        }

        $validated = $request->validate([
            'come_in' => ['sometimes', 'nullable', 'date'],
            'get_out' => ['sometimes', 'nullable', 'date'],
            'break_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'edit_reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $department = $target->department;

        if (!$department) {
            return response()->json(['message' => 'This user has no department.'], 422);
        }

        $tz = $department->timezone;
        $rowDate = $attendance->date->toDateString();

        // Times are sent in the department's local time (or with an offset) and saved in UTC.
        $parse = fn($value) => $value ? Carbon::parse($value, $tz)->utc() : null;

        $comeIn = array_key_exists('come_in', $validated) ? $parse($validated['come_in']) : $attendance->come_in;
        $getOut = array_key_exists('get_out', $validated) ? $parse($validated['get_out']) : $attendance->get_out;

        if ($getOut && !$comeIn) {
            return response()->json(['message' => 'Check-out needs a check-in.'], 422);
        }

        if ($comeIn && $getOut && $getOut->lessThanOrEqualTo($comeIn)) {
            return response()->json(['message' => 'Check-out must be after check-in.'], 422);
        }

        foreach ([$comeIn, $getOut] as $time) {
            if ($time && $time->copy()->setTimezone($tz)->toDateString() !== $rowDate) {
                return response()->json(['message' => 'Times must be on the same date as the attendance row.'], 422);
            }
        }

        // A present or late day must have a check-in time.
        if (
            array_key_exists('status', $validated)
            && in_array($validated['status'], ['present', 'late'], true)
            && !$comeIn
        ) {
            return response()->json(['message' => 'Present or late needs a check-in time.'], 422);
        }

        $data = [
            'come_in' => $comeIn,
            'get_out' => $getOut,
            'verification_method' => 'manual',
            'edited_by' => $current->id,
            'edit_reason' => $validated['edit_reason'],
        ];

        if (array_key_exists('break_minutes', $validated)) {
            $data['break_minutes'] = $validated['break_minutes'];
        }

        if (array_key_exists('status', $validated)) {
            $data['status'] = $validated['status'];
        } elseif (array_key_exists('come_in', $validated)) {
            // Check-in time changed: work out the status again.
            // If it was cleared, the day has no check-in, so it becomes absent.
            $data['status'] = $comeIn ? $this->statusForCheckIn($department, $comeIn) : 'absent';
        }

        $attendance->update($data);

        return response()->json([
            'message' => 'Attendance updated successfully.',
            'attendance' => $attendance->fresh(),
        ]);
    }

    public function resetFaceEnrollment(
        Request $request,
        string $userId,
        FaceRecognitionService $faceRecognition,
        AccountNotificationService $notifications
    ): JsonResponse {
        $actor = $request->user();

        abort_unless(
            in_array($actor->role, ['admin', 'hr'], true),
            403,
            'You are not authorized to reset face enrollment.'
        );

        $user = User::findOrFail($userId);
        abort_if($user->archived_at !== null, 422, 'Archived profiles cannot be reset.');

        if (!$faceRecognition->deleteEnrollment($user->id)) {
            return response()->json([
                'message' => 'The face service could not remove this enrollment. No account status was changed.',
            ], 503);
        }

        $user->forceFill(['face_enrolled_at' => null])->save();

        $profileUrl = match ($user->role) {
            'admin' => route('terviq.admin.users.show', ['id' => $user->id]),
            'hr' => route('terviq.employee.profile', ['mode' => 'personal']),
            default => route('terviq.employee.profile'),
        };
        $emailSent = $notifications->sendFaceEnrollmentReset($user, $profileUrl);

        return response()->json([
            'success' => true,
            'email_sent' => $emailSent,
            'message' => $emailSent
                ? 'Face enrollment was removed and the employee was emailed a link to enroll again.'
                : 'Face enrollment was removed, but email delivery is not configured. Contact the employee so they can enroll again.',
            'data' => [
                'user_id' => $user->id,
                'face_enrolled_at' => $user->face_enrolled_at,
            ],
        ]);
    }
}
