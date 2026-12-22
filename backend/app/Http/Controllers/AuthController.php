<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountNotificationService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tymon\JWTAuth\JWTGuard;
use Illuminate\Support\Facades\Log;
use Throwable;
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        // Staff portal: employee + HR only. Admin is rejected here.
        return $this->attemptLogin($request, ['hr', 'employee']);
    }

    public function adminLogin(Request $request): JsonResponse
    {
        // Admin portal: admin only.
        return $this->attemptLogin($request, ['admin']);
    }

    /**
     * Normalize the DB role into a portal role.
     */
    private function portalRole(?string $role): string
    {
        return match ($role) {
            'admin' => 'admin',
            'hr', 'supervisor_hr', 'hr_supervisor' => 'hr',
            'employee', 'department_head' => 'employee',
            default => '',
        };
    }

    /**
     * Shared login logic. $allowedRoles is decided by the endpoint, never by the client.
     */
    private function attemptLogin(Request $request, array $allowedRoles): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $token = $this->guard()->attempt($credentials + ['archived_at' => null]);

        if (!$token) {
            return response()->json(['message' => 'Email or password is wrong'], 401);
        }

        $role = $this->portalRole($this->guard()->user()?->role);

        if (!in_array($role, $allowedRoles, true)) {
            // Credentials were correct, but this account does not belong to this portal.
            // Invalidate the token that was just issued and do not set the cookie.
            $this->guard()->logout();

            return response()->json([
                // Same message as a wrong password so the portal does not reveal which accounts exist.
                'message' => 'Email or password is wrong',
            ], 401)->withoutCookie('token');
        }

        $minutes = $this->guard()->factory()->getTTL();

        return response()
            ->json(['message' => 'Login successful', 'role' => $role])
            ->cookie('token', $token, $minutes, '/', null, app()->isProduction(), true, false, 'lax');
    }


    public function firstLoginPassword(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user || !$user->must_change_password) {
            return response()->json([
                'message' => 'This account does not require a first-login password change.',
            ], 409);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        return response()
            ->json(['message' => 'Your password has been updated. Please sign in again.'])
            ->withoutCookie('token');
    }

    public function refresh(): JsonResponse
    {
        try {
            return response()
            ->json(['user' => $this->guard()->user()]) 
            ->cookie('token',$this->tokenResponse($this->guard()->refresh()) , 30, '/', null, app()->isProduction(), true, false, 'lax');
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Cannot refresh'], 401);
        }
    }

    public function logout(): JsonResponse
    {
        return response()->json(['message' => 'Successfully logged out'])->withoutCookie('token');
    }



    public function forgotPassword(
        Request $request,
        AccountNotificationService $notifications
    ): JsonResponse {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'error' => 'Email not found'
            ], 404);
        }

        $emailSent = $this->issuePasswordResetCode($user, $notifications);

        if (!$emailSent) {
            return response()->json([
                'message' => 'Email delivery is not configured. Contact your TERVIQ administrator.',
                'email_sent' => false,
            ], 503);
        }

        return response()->json([
            'message' => 'A password reset code was sent to your work email.',
            'email_sent' => true,
        ], 200);
    }

    public function sendAdminPasswordReset(
        Request $request,
        User $user,
        AccountNotificationService $notifications
    ): JsonResponse {
        abort_if(
            $user->id === $request->user()->id || $user->role === 'admin' || $user->archived_at,
            403,
            'This account cannot be reset from the employee profile.'
        );

        $emailSent = $this->issuePasswordResetCode($user, $notifications);

        if (!$emailSent) {
            return response()->json([
                'message' => 'The reset email could not be delivered. Configure the app mailer and try again.',
                'email_sent' => false,
            ], 503);
        }

        return response()->json([
            'message' => 'Password reset instructions were emailed to the employee.',
            'email_sent' => true,
        ]);
    }

    private function issuePasswordResetCode(
        User $user,
        AccountNotificationService $notifications
    ): bool {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $code = '';

        for ($i = 0; $i < 6; $i++) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }

        Cache::put(
            'password_reset_' . $user->id,
            Hash::make($code),
            now()->addMinutes(5)
        );

        $resetUrl = route('terviq.password.reset', [
            'code' => $code,
            'email' => $user->email,
        ]);

        if ($notifications->sendPasswordResetCode($user, $code, $resetUrl)) {
            return true;
        }

        Cache::forget('password_reset_' . $user->id);

        return false;
    }
 public function resetPassword(Request $request) {
    $request->validate([
        'email' => 'required|email',
        'code' => 'required|string|size:6',
        'password' => 'required|string|min:8',
    ]);

    $user = User::where('email', $request->email)->first();

    if (!$user) {
        return response()->json([
            'error' => 'Invalid reset details'
        ], 400);
    }

    $storedCode = Cache::get('password_reset_' . $user->id);

    if (!$storedCode || !Hash::check($request->code, $storedCode)) {
        return response()->json([
            'error' => 'Invalid or expired code'
        ], 400);
    }

    $user->update([
        'password' => Hash::make($request->password),
        'must_change_password' => false,
    ]);

    Cache::forget('password_reset_' . $user->id);

    return response()->json([
        'message' => 'Password reset successful'
    ], 200);
}

    /** @return JWTGuard */
    private function guard()
    {
        return auth('api');
    }

    private function tokenResponse(string $token): JsonResponse
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->guard()->factory()->getTTL() * 60,
        ]);
    }



   
public function me(): JsonResponse
{
    /** @var User|null $user */
    $user = $this->guard()->user();

    if (!$user) {
        return response()->json([
            'message' => 'Unauthenticated'
        ], 401);
    }

    return response()->json([
        'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'department_id' => $user->department_id,
            'is_supervisor' => (bool) $user->is_supervisor,
            'is_head_of_department' => $user->headedDepartments()->exists(),
            'headed_department_ids' => $user->headedDepartments()->pluck('id')->all(),
            'face_enrolled_at' => $user->face_enrolled_at,
            'must_change_password' => (bool) $user->must_change_password,
        ]
    ]);
}
}
