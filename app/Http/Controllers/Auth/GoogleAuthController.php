<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Chat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
            
            $user = User::updateOrCreate(
                [
                    'provider' => 'google',
                    'provider_id' => $googleUser->getId(),
                ],
                [
                    'name' => $googleUser->getName() ?? 'Google User',
                    'email' => $googleUser->getEmail(),
                    'avatar' => $googleUser->getAvatar(),
                    'username' => null, 
                ]
            );

            // Block suspended accounts
            if ($user->status === 'suspended') {
                return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/login?error=suspended');
            }

            if ($user->roles()->exists() === false) {
                $user->assignRole('customer');
            }

            $sessionId = $request->session()->getId();
            Chat::where('user_id', $sessionId)->update(['user_id' => $user->id]);

            // Eager load roles
            $user->load('roles');

            // Generate an explicit API bearer token for Nuxt
            $token = $user->createToken('auth_token')->plainTextToken;

            Auth::login($user, true);

            // Redirect to callback landing pad with token query param
            return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/auth/callback?token=' . urlencode($token));
            
        } catch (\Exception $e) {
            Log::error('Google OAuth error: ' . $e->getMessage());
            return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/login?error=auth_failed');
        }
    }
}
