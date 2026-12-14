<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $abilities = $token->abilities ?? [];
            $isPending = in_array('2fa:pending', $abilities, true) && !in_array('*', $abilities, true);

            if ($isPending) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Two-factor verification required to access this resource.',
                    'requires_two_factor' => true,
                ], 423);
            }
        }

        return $next($request);
    }
}
