<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\PlatformSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    public function store(LoginRequest $request): JsonResponse
    {
        $request->authenticate();

        $user = $request->user();
        if (($user->status ?? 'active') === 'suspended') {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json([
                'message' => 'Your account has been suspended. Please contact support.',
            ], 403);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->load('roles');

        $requiresTwoFactor = $user->two_factor_enabled;
        $enforcedForAdmin = (bool) PlatformSetting::getValue('security.enforce_admin_2fa', false);
        $requiresTwoFactorSetup = $user->hasRole('admin') && $enforcedForAdmin && !$requiresTwoFactor;

        $abilities = $requiresTwoFactor ? ['2fa:pending'] : ['*'];
        $token = $user->createToken('auth_token', $abilities)->plainTextToken;

        return response()->json([
            'user' => $user,
            'access_token' => $token,
            'requires_two_factor' => $requiresTwoFactor,
            'requires_two_factor_setup' => $requiresTwoFactorSetup,
        ]);
    }

    public function destroy(Request $request): Response
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        $token = $request->user()?->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }
}
