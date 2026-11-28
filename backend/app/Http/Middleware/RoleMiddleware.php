<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->attributes->get('auth_role');

        if (!$role || !is_string($role)) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (!in_array($role, $roles, true)) {
            return response()->json([
                'message' => "You don't have permission to access this resource.",
            ], 403);
        }

        return $next($request);
    }
}