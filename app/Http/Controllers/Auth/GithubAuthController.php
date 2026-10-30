<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Chat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class GithubAuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('github')->stateless()->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $githubUser = Socialite::driver('github')->stateless()->user();
            
            $user = User::updateOrCreate(
                [
                    'provider' => 'github',
                    'provider_id' => $githubUser->getId(),
                ],
                [
                    'name' => $githubUser->getName() ?? 'GitHub User',
                    'email' => $githubUser->getEmail(),
                    'avatar' => $githubUser->getAvatar(),
                    'username' => $githubUser->getNickname(),
                ]
            );

            // Block suspended accounts
            if ($user->status === 'suspended') {
                return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/login?error=suspended');
            }

            // Assign baseline customer access only if user has no roles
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
            Log::error('GitHub OAuth error: ' . $e->getMessage());
            return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/login?error=auth_failed');
        }
    }
}
