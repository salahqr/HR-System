<?php

namespace App\Http\Controllers;
use App\Models\{LeaveRequest, User};
use App\Models\Holiday;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeaveRequestController extends Controller
{
    private function isSupervisor(User $u): bool
    {
        return $u->role === 'hr' && $u->is_supervisor;
    }

    private function canDecide(User $actor, User $owner): bool
    {
        if ($actor->id === $owner->id) return false;              // never your own
        if ($this->isSupervisor($actor)) return true;             // employee, hr, admin
        if ($actor->role === 'hr')       return $owner->role === 'employee';
        if ($actor->role === 'admin')    return in_array($owner->role, ['hr', 'employee']);
        return false;
    }

    private function canView(User $actor, User $owner): bool
    {
        return $actor->id === $owner->id || $this->canDecide($actor, $owner);
    }

    // ---------- show ----------

    public function index(Request $request)
    {
        $user = $request->user();
        $q = LeaveRequest::with('user:id,name,role,department_id')->latest();

        if ($user->role === 'employee') {
            $q->where('user_id', $user->id);
        } elseif ($user->role === 'hr' && !$user->is_supervisor) {
            $q->where(fn ($w) => $w->where('user_id', $user->id)
                ->orWhereHas('user', fn ($u) => $u->where('role', 'employee')));
        } elseif ($user->role === 'admin') {
            $q->where(fn ($w) => $w->where('user_id', $user->id)
                ->orWhereHas('user', fn ($u) => $u->whereIn('role', ['hr', 'employee'])));
        }
        // supervisor HR: no filter, sees everything

        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }

        return $q->paginate(15);
    }

    public function show(Request $request, string $id)
    {
        $leave = LeaveRequest::with(['user:id,name,role', 'approver:id,name'])->findOrFail($id);
        abort_unless($this->canView($request->user(), $leave->user), 403);
        return $leave;
    }

    // ---------- create (shares the same helpers) ----------

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['employee', 'hr'], true), 403, 'Only employees and HR users can request leave.');
        abort_if(!$user->department, 422, 'A department is required to request leave.');
        $data = $this->validated($request);

        return DB::transaction(function () use ($user, $data) {
            $lockedUser = User::with('department')->lockForUpdate()->findOrFail($user->id);
            $data['amount'] = $this->calcAmount($lockedUser, $data);
            $this->assertValid($lockedUser, $data);

            return response()->json(
                LeaveRequest::create($data + ['user_id' => $lockedUser->id]), 201
            );
        });
    }

    // ---------- update: owner edits own pending request ----------

    public function update(Request $request, string $id)
    {
        $user = $request->user();
        $data = $this->validated($request);

        return DB::transaction(function () use ($user, $id, $data) {
            $leave = LeaveRequest::lockForUpdate()->findOrFail($id);
            abort_unless($leave->user_id === $user->id, 403);
            abort_unless($leave->status === 'pending', 422, 'Only pending requests can be edited.');

            $lockedUser = User::with('department')->lockForUpdate()->findOrFail($user->id);
            abort_if(!$lockedUser->department, 422, 'A department is required to request leave.');
            $data['amount'] = $this->calcAmount($lockedUser, $data);
            $this->assertValid($lockedUser, $data, $leave->id);

            $leave->update($data);
            return $leave->fresh();
        });
    }

    // ---------- decide: HR / admin approve or reject ----------

    public function decide(Request $request, string $id)
    {
        $data = $request->validate([
            'status'           => 'required|in:approved,rejected',
            'decision_comment' => 'required_if:status,rejected|nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($request, $id, $data) {
            $leave = LeaveRequest::lockForUpdate()->findOrFail($id);
            $owner = User::lockForUpdate()->findOrFail($leave->user_id);

            abort_unless($this->canDecide($request->user(), $owner), 403);
            abort_unless($leave->status === 'pending', 422, 'Already decided.');

            if ($data['status'] === 'approved') {
                abort_if($this->remaining(
                    $owner,
                    $leave->leave_type,
                    Carbon::parse($leave->start_date)->year,
                    $leave->id
                ) < $leave->amount,
                    422, 'Not enough balance.');
            }

            $leave->update([
                'status'           => $data['status'],
                'approved_by'      => $request->user()->id,
                'decision_comment' => $data['decision_comment'] ?? null,
            ]);

            return $leave->fresh();
        });
    }

    // ---------- cancel: owner only ----------

    public function cancel(Request $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $leave = LeaveRequest::lockForUpdate()->findOrFail($id);
            abort_unless($leave->user_id === $request->user()->id, 403);

            if ($leave->status === 'approved') {
                abort_unless($leave->start_date->isFuture(), 422, 'Leave already started.');
            } else {
                abort_unless($leave->status === 'pending', 422, 'Cannot cancel this request.');
            }

            $leave->update(['status' => 'cancelled']);
            return $leave->fresh();
        });
    }

    // ---------- helpers ----------

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'leave_type' => 'required|in:medical,normal',
            'leave_kind' => 'required|in:full_day,early',
            'start_date' => 'required|date',
            'end_date'   => 'nullable|required_if:leave_kind,full_day|date|after_or_equal:start_date',
            'leave_time' => 'nullable|required_if:leave_kind,early|date_format:H:i',
            'note'       => 'nullable|string|max:255',
        ]);

        if ($data['leave_kind'] === 'early') {
            $data['end_date'] = $data['start_date'];
        } else {
            $data['leave_time'] = null;
        }

        $timezone = $request->user()->department?->timezone ?? config('app.timezone');
        abort_if(
            Carbon::parse($data['start_date'])->toDateString() < Carbon::now($timezone)->toDateString(),
            422,
            'Leave must start today or later in your department timezone.'
        );

        if (Carbon::parse($data['start_date'])->year !== Carbon::parse($data['end_date'])->year) {
            abort(422, 'A leave request cannot cross calendar years. Submit separate requests for each year.');
        }

        return $data;
    }

    private function calcAmount(User $user, array $d): float
    {
        if ($d['leave_kind'] === 'early') {
            $timezone = $user->department?->timezone ?? config('app.timezone');
            $workingDays = array_map('strtolower', (array) ($user->department?->working_days ?? []));
            $date = Carbon::parse($d['start_date'], $timezone);
            abort_unless(
                in_array(strtolower($date->format('D')), $workingDays, true)
                    && !Holiday::isActiveOn($date->toDateString()),
                422,
                'Early leave must be requested on a scheduled working day.'
            );
            $shiftStart = Carbon::parse($d['start_date'] . ' ' . $user->department?->work_start_time, $timezone);
            $shiftEnd = $shiftStart->copy()->addHours(8);
            $leaveAt = Carbon::parse($d['start_date'] . ' ' . $d['leave_time'], $timezone);
            abort_unless(
                $leaveAt->greaterThan($shiftStart) && $leaveAt->lessThan($shiftEnd),
                422,
                'Early leave time must fall within your scheduled eight-hour workday.'
            );
            $remainingSeconds = max(0, min(
                8 * 60 * 60,
                $shiftEnd->getTimestamp() - $leaveAt->getTimestamp()
            ));

            return round($remainingSeconds / (8 * 60 * 60), 2);
        }

        $workDays = $user->department?->working_days ?? ['mon', 'tue', 'wed', 'thu', 'fri'];
        $count = 0;
        foreach (CarbonPeriod::create($d['start_date'], $d['end_date']) as $day) {
            if (in_array(strtolower($day->format('D')), $workDays)
                && !Holiday::isActiveOn($day->toDateString())) {
                $count++;
            }
        }
        return $count;
    }

    private function remaining(User $u, string $type, int $year, ?string $ignoreRequestId = null): float
    {
        // The request being approved can be excluded so its own pending amount
        // does not count against itself. Request rows are the source of truth,
        // which also makes balances roll over naturally each calendar year.
        $committed = LeaveRequest::where('user_id', $u->id)
            ->where('leave_type', $type)
            ->whereYear('start_date', $year)
            ->whereIn('status', ['pending', 'approved'])
            ->when($ignoreRequestId, fn ($q) => $q->where('id', '!=', $ignoreRequestId))
            ->sum('amount');

        return (float) $u->{$type . '_allowance'} - (float) $committed;
    }

    private function assertValid(User $user, array $d, ?string $ignoreId = null): void
    {
        abort_if($d['amount'] <= 0, 422, 'No working days in that range.');

        $overlap = LeaveRequest::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->where('start_date', '<=', $d['end_date'])
            ->where('end_date', '>=', $d['start_date'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
        abort_if($overlap, 422, 'You already have a request in these dates.');

        abort_if($this->remaining(
            $user,
            $d['leave_type'],
            Carbon::parse($d['start_date'])->year,
            $ignoreId
        ) < $d['amount'],
            422, 'Not enough balance.');
    }
    
    // ---------- employee-specific leave history ----------

public function employeeHistory(Request $request, string $userId)
{
    $actor = $request->user();
    $owner = User::findOrFail($userId);
    $validated = $request->validate([
        'status' => ['sometimes', 'nullable', Rule::in(['pending', 'approved', 'rejected', 'cancelled'])],
        'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
    ]);

    // Check whether the signed-in user can view this employee's records.
    abort_unless($this->canView($actor, $owner), 403,
        'You are not authorized to view this employee leave history.');

    return LeaveRequest::with([
            'user:id,name,role,department_id',
            'approver:id,name'
        ])
        ->where('user_id', $owner->id)
        ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
        ->latest()
        ->paginate($validated['per_page'] ?? 15)
        ->withQueryString();
}
    
    }
