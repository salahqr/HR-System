<?php

namespace App\Http\Controllers;

use App\Models\SalaryChange;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalaryController extends Controller
{
    private function mayManage(User $actor, User $target): bool
    {
        return ($actor->role === 'admin' || ($actor->role === 'hr' && $actor->is_supervisor))
            && $actor->canManage($target) && $target->role !== 'admin';
    }

    public function index(Request $request)
    {
        $actor = $request->user();
        abort_unless($actor->role === 'admin' || ($actor->role === 'hr' && $actor->is_supervisor), 403);
        $users = User::with('department:id,name')->whereIn('role', ['hr', 'employee'])->whereNull('archived_at')->get()
            ->filter(fn ($user) => $this->mayManage($actor, $user))->values();
        return response()->json($users->map(fn ($user) => [
            'id' => $user->id, 'name' => $user->name, 'job_title' => $user->job_title,
            'department' => $user->department?->name, 'salary' => $user->salary,
        ]));
    }

    public function history(Request $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor->id === $user->id || $this->mayManage($actor, $user), 403);
        return response()->json($user->salaryChanges()->with('changedBy:id,name')->latest('effective_date')->paginate(20));
    }

    public function store(Request $request, User $user)
    {
        $actor = $request->user();
        abort_unless($this->mayManage($actor, $user), 403);
        $data = $request->validate([
            'new_amount' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'effective_date' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $change = DB::transaction(function () use ($user, $actor, $data) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $latestEffectiveDate = SalaryChange::where('user_id', $locked->id)->max('effective_date');
            if ($latestEffectiveDate && $data['effective_date'] < $latestEffectiveDate) {
                throw ValidationException::withMessages([
                    'effective_date' => 'Salary changes must be entered in effective-date order.',
                ]);
            }
            $change = SalaryChange::create([
                'user_id' => $locked->id, 'changed_by' => $actor->id,
                'previous_amount' => $locked->salary, 'new_amount' => $data['new_amount'],
                'effective_date' => $data['effective_date'], 'reason' => $data['reason'] ?? null,
            ]);
            $locked->update(['salary' => $data['new_amount']]);
            return $change;
        });
        return response()->json($change->load('changedBy:id,name'), 201);
    }
}
