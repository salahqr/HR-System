<?php

namespace App\Http\Controllers;

use App\Models\Appraisal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppraisalController extends Controller
{
    private function mayReview(User $actor, User $employee): bool
    {
        return $actor->canManage($employee) && $employee->role !== 'admin';
    }

    public function index(Request $request)
    {
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['admin', 'hr'], true), 403);
        $visibleIds = User::whereIn('role', $actor->role === 'admin' || $actor->is_supervisor ? ['hr', 'employee'] : ['employee'])
            ->whereNull('archived_at')->get()->filter(fn ($u) => $this->mayReview($actor, $u))->pluck('id');

        return Appraisal::with(['employee:id,name,job_title,department_id', 'reviewer:id,name'])
            ->whereIn('employee_id', $visibleIds)->latest('period_end')->paginate(20);
    }

    public function my(Request $request)
    {
        return $request->user()->appraisalsAsEmployee()->where('status', 'published')
            ->with('reviewer:id,name')->latest('period_end')->paginate(10);
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['admin', 'hr'], true), 403);
        $data = $request->validate([
            'employee_id' => ['required', 'uuid', 'exists:users,id'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'achievements' => ['nullable', 'string', 'max:5000'],
            'improvements' => ['nullable', 'string', 'max:5000'],
            'goals' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);
        $employee = User::findOrFail($data['employee_id']);
        abort_unless($this->mayReview($actor, $employee), 403, 'You cannot review this account.');
        $data['reviewer_id'] = $actor->id;
        $data['published_at'] = $data['status'] === 'published' ? now() : null;
        return response()->json(Appraisal::create($data)->load(['employee:id,name,job_title,department_id', 'reviewer:id,name']), 201);
    }

    public function update(Request $request, Appraisal $appraisal)
    {
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['admin', 'hr'], true), 403);
        $employee = $appraisal->employee;
        abort_unless($this->mayReview($actor, $employee), 403);
        $data = $request->validate([
            'period_start' => ['sometimes', 'required', 'date'],
            'period_end' => ['sometimes', 'required', 'date', 'after_or_equal:period_start'],
            'rating' => ['sometimes', 'required', 'integer', 'between:1,5'],
            'achievements' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'improvements' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'goals' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status' => ['sometimes', 'required', Rule::in(['draft', 'published'])],
        ]);
        if (($data['status'] ?? $appraisal->status) === 'published' && !$appraisal->published_at) $data['published_at'] = now();
        $appraisal->update($data);
        return response()->json($appraisal->fresh()->load(['employee:id,name,job_title,department_id', 'reviewer:id,name']));
    }
}
