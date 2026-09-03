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

            // THE FIX: Immediately block suspended users from logging in
            if ($user->status === 'suspended') {
                return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/login?error=suspended');
            }

            // Assign baseline customer access only if the user has no existing roles
            if ($user->roles()->exists() === false) {
                $user->assignRole('customer');
            }

            $sessionId = $request->session()->getId();
            Chat::where('user_id', $sessionId)->update(['user_id' => $user->id]);

            Auth::login($user, true);

            // Redirects to the Nuxt hydration landing pad to secure the cookie in Incognito
            return redirect(env('FRONTEND_URL', 'http://localhost:3000'). '/auth/callback');
            
        } catch (\Exception $e) {
            Log::error('GitHub OAuth error: ' . $e->getMessage());
            return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/?error=auth_failed');
        }
    }
}