<?php

namespace App\Http\Controllers;

use App\Models\Strike;
use App\Models\User;
use Illuminate\Http\Request;

class StrikeController extends Controller
{
    // HR+: all strikes, optional ?user_id=&status=active|revoked
    public function index(Request $request)
    {
        abort_unless($request->user()->isHrOrAbove(), 403);

        $strikes = Strike::with(['user:id,name', 'issuer:id,name', 'warnings:id,strike_id,reason'])
            ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->status === 'active',  fn ($q) => $q->whereNull('revoked_at'))
            ->when($request->status === 'revoked', fn ($q) => $q->whereNotNull('revoked_at'))
            ->latest()
            ->paginate(20);

        return response()->json($strikes);
    }

    // Employee: my own strikes
    public function my(Request $request)
    {
        return response()->json(
            Strike::with('warnings:id,strike_id,reason')
                ->where('user_id', $request->user()->id)
                ->latest()
                ->paginate(20)
        );
    }

    // Manual strike (no warnings needed)
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id'        => ['required', 'uuid', 'exists:users,id'],
            'reason'         => ['required', 'string', 'max:255'],
            'penalty_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $issuer = $request->user();
        $target = User::with('department')->findOrFail($data['user_id']);

        abort_unless($issuer->canManage($target), 403, 'You cannot issue a strike to this user');

        $strike = Strike::create([
            'user_id'        => $target->id,
            'issued_by'      => $issuer->id,
            'reason'         => $data['reason'],
            'penalty_amount' => $data['penalty_amount'] ?? $target->department?->strike_amount,
            'is_automatic'   => false,
        ]);

        return response()->json($strike, 201);
    }

    public function revoke(Request $request, Strike $strike)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        abort_unless($request->user()->canManage($strike->user), 403);
        abort_if($strike->revoked_at, 422, 'Already revoked');

        // warnings stay linked and stay "used" (per your rule)
        $strike->update([
            'revoked_at'     => now(),
            'revoked_by'     => $request->user()->id,
            'revoked_reason' => $data['reason'],
        ]);

        return response()->json($strike->fresh());
    }
}