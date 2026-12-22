<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HolidayController extends Controller
{
    private function canManage(Request $request): bool
    {
        $user = $request->user();
        return $user->role === 'admin' || ($user->role === 'hr' && $user->is_supervisor);
    }

    public function index(Request $request)
    {
        $status = $request->validate([
            'status' => ['sometimes', Rule::in(['active', 'archived', 'all'])],
        ])['status'] ?? 'active';

        $query = Holiday::query()->orderBy('date');
        if ($status === 'active') {
            $query->whereNull('archived_at');
        } elseif ($status === 'archived') {
            $query->whereNotNull('archived_at');
        }

        return response()->json($query->paginate(100));
    }

    public function store(Request $request)
    {
        abort_unless($this->canManage($request), 403);

        $data = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(Holiday::create($data), 201);
    }

    public function update(Request $request, Holiday $holiday)
    {
        abort_unless($this->canManage($request), 403);

        $data = $request->validate([
            'date' => ['sometimes', 'required', 'date', Rule::unique('holidays', 'date')->ignore($holiday->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $holiday->update($data);
        return response()->json($holiday->fresh());
    }

    public function archive(Request $request, Holiday $holiday)
    {
        abort_unless($this->canManage($request), 403);
        abort_if($holiday->archived_at, 422, 'Holiday is already archived.');

        $holiday->update(['archived_at' => now()]);
        return response()->json($holiday->fresh());
    }

    public function restore(Request $request, Holiday $holiday)
    {
        abort_unless($this->canManage($request), 403);
        abort_unless($holiday->archived_at, 422, 'Holiday is not archived.');

        $holiday->update(['archived_at' => null]);
        return response()->json($holiday->fresh());
    }
}
