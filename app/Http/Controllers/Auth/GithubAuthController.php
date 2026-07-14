<?php

namespace App\Http\Controllers\Auth; // Notice the updated namespace!

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Chat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GithubAuthController extends Controller
{
    /**
     * Redirects the user to GitHub
     */
    public function redirect()
    {
        return Socialite::driver('github')->stateless()->redirect();
    }

    /**
     * Handles the callback from GitHub
     */
    public function callback(Request $request)
    {
        try {
            $githubUser = Socialite::driver('github')->stateless()->user();
            
            // Find or create the user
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

            // Re-assign anonymous chats
            $sessionId = $request->session()->getId();
            Chat::where('user_id', $sessionId)->update(['user_id' => $user->id]);

            // Log the user in securely
            Auth::login($user, true);

            // Redirect back to your Nuxt Frontend URL
            return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/chat');
            
        } catch (\Exception $e) {
            \Log::error('GitHub OAuth error: ' . $e->getMessage());
            return redirect(env('FRONTEND_URL', 'http://localhost:3000') . '/?error=auth_failed');
        }
    }
}