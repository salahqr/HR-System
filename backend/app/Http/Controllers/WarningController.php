<?php

namespace App\Http\Controllers;

use App\Models\Strike;
use App\Models\User;
use App\Models\Warning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarningController extends Controller
{
    // HR+: all warnings, optional filters ?user_id=&status=active|revoked|used
    public function index(Request $request)
    {
        abort_unless($request->user()->isHrOrAbove(), 403);

        $warnings = Warning::with(['user:id,name', 'issuer:id,name'])
            ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->status === 'active', fn ($q) => $q->whereNull('revoked_at')->whereNull('strike_id'))
            ->when($request->status === 'used',   fn ($q) => $q->whereNull('revoked_at')->whereNotNull('strike_id'))
            ->when($request->status === 'revoked', fn ($q) => $q->whereNotNull('revoked_at'))
            ->latest()
            ->paginate(20);

        return response()->json($warnings);
    }

    // Employee: my own warnings
    public function my(Request $request)
    {
        return response()->json(
            Warning::where('user_id', $request->user()->id)->latest()->paginate(20)
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'uuid', 'exists:users,id'],
            'reason'  => ['required', 'string', 'max:255'],
        ]);

        $issuer = $request->user();
        $target = User::with('department')->findOrFail($data['user_id']);

        abort_unless($issuer->canManage($target), 403, 'You cannot issue a warning to this user');
        abort_if(! $target->department, 422, 'User has no department');

        $result = DB::transaction(function () use ($target, $issuer, $data) {
            // lock the user row so two simultaneous warnings can't both trigger a strike
            User::whereKey($target->id)->lockForUpdate()->first();

            $warning = Warning::create([
                'user_id'   => $target->id,
                'issued_by' => $issuer->id,
                'reason'    => $data['reason'],
            ]);

            $limit = $target->department->warnings_per_strike;

            $pending = Warning::where('user_id', $target->id)
                ->whereNull('strike_id')
                ->whereNull('revoked_at')
                ->orderBy('created_at')
                ->limit($limit)
                ->get();

            $strike = null;

            if ($pending->count() >= $limit) {
                $strike = Strike::create([
                    'user_id'        => $target->id,
                    'reason'         => "Reached {$limit} warnings",
                    'penalty_amount' => $target->department->strike_amount,
                    'is_automatic'   => true,
                ]);

                Warning::whereIn('id', $pending->pluck('id'))->update(['strike_id' => $strike->id]);
            }

            return compact('warning', 'strike');
        });

        return response()->json($result, 201);
    }

    public function revoke(Request $request, Warning $warning)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        abort_unless($request->user()->canManage($warning->user), 403);
        abort_if($warning->revoked_at, 422, 'Already revoked');

        $warning->update([
            'revoked_at'     => now(),
            'revoked_by'     => $request->user()->id,
            'revoked_reason' => $data['reason'],
        ]);

        return response()->json($warning->fresh());
    }
}