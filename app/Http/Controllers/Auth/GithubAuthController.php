<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;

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

            $existing = User::where('provider', 'github')
                ->where('provider_id', $githubUser->getId())
                ->first();

            if ($existing) {
                $existing->update([
                    'name' => $githubUser->getName() ?: $existing->name,
                    'email' => $existing->email ?: $githubUser->getEmail(),
                    'avatar' => $existing->avatar ?: $githubUser->getAvatar(),
                    'username' => $existing->username ?: $githubUser->getNickname(),
                ]);
                $user = $existing;
            } else {
                $user = User::create([
                    'provider' => 'github',
                    'provider_id' => $githubUser->getId(),
                    'name' => $githubUser->getName() ?? 'GitHub User',
                    'email' => $githubUser->getEmail(),
                    'avatar' => $githubUser->getAvatar(),
                    'username' => $githubUser->getNickname(),
                ]);
            }

            if (($user->status ?? 'active') === 'suspended') {
                $err = 'suspended';
                return response()->make("
                    <!DOCTYPE html>
                    <html>
                    <body>
                        <script>
                            if (window.opener) {
                                window.opener.postMessage({ type: 'OAUTH_AUTH_ERROR', error: '{$err}' }, '*');
                                window.close();
                            } else {
                                window.location.href = '" . env('FRONTEND_URL', 'http://localhost:3000') . "/login?error=suspended';
                            }
                        </script>
                        <p>Account suspended. Please contact support.</p>
                    </body>
                    </html>
                ", 200, ['Content-Type' => 'text/html']);
            }

            if ($user->roles()->exists() === false) {
                Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
                $user->assignRole('customer');
            }

            try {
                if ($request->hasSession()) {
                    $sessionId = $request->session()->getId();
                    Chat::where('user_id', $sessionId)->update(['user_id' => $user->id]);
                }
            } catch (\Throwable) {
                // Ignore session store absence for stateless API calls
            }

            $user->load('roles');

            $requiresTwoFactor = $user->two_factor_enabled;
            $enforcedForAdmin = (bool) PlatformSetting::getValue('security.enforce_admin_2fa', false);
            $requiresTwoFactorSetup = $user->hasRole('admin') && $enforcedForAdmin && !$requiresTwoFactor;

            $abilities = $requiresTwoFactor ? ['2fa:pending'] : ['*'];
            $token = $user->createToken('auth_token', $abilities)->plainTextToken;
            $userData = json_encode($user);

            Auth::login($user, true);

            return response()->make("
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Authentication Successful</title>
                    <style>
                        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; background: #0f172a; color: #fff; text-align: center; }
                        .card { padding: 24px; border-radius: 12px; background: #1e293b; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
                        .spinner { width: 32px; height: 32px; border: 3px solid rgba(255,255,255,0.1); border-top-color: #3b82f6; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 16px; }
                        @keyframes spin { to { transform: rotate(360deg); } }
                    </style>
                </head>
                <body>
                    <div class='card'>
                        <div class='spinner'></div>
                        <h2 style='margin: 0 0 8px; font-size: 18px;'>Connecting to T-J Tech...</h2>
                        <p style='margin: 0; color: #94a3b8; font-size: 14px;'>Completing sign in and closing window.</p>
                    </div>
                    <script>
                        (function() {
                            var payload = {
                                type: 'OAUTH_AUTH_SUCCESS',
                                token: " . json_encode($token) . ",
                                user: " . $userData . ",
                                requires_two_factor: " . ($requiresTwoFactor ? 'true' : 'false') . ",
                                requires_two_factor_setup: " . ($requiresTwoFactorSetup ? 'true' : 'false') . "
                            };
                            if (window.opener) {
                                window.opener.postMessage(payload, '*');
                                setTimeout(function() { window.close(); }, 300);
                            } else {
                                window.location.href = '" . env('FRONTEND_URL', 'http://localhost:3000') . "/auth/callback?token=" . urlencode($token) . "';
                            }
                        })();
                    </script>
                </body>
                </html>
            ", 200, ['Content-Type' => 'text/html']);
        } catch (\Exception $e) {
            Log::error('GitHub OAuth error: ' . $e->getMessage());
            $errorMsg = addslashes($e->getMessage());
            return response()->make("
                <!DOCTYPE html>
                <html>
                <body>
                    <script>
                        if (window.opener) {
                            window.opener.postMessage({ type: 'OAUTH_AUTH_ERROR', error: '{$errorMsg}' }, '*');
                            window.close();
                        } else {
                            window.location.href = '" . env('FRONTEND_URL', 'http://localhost:3000') . "/login?error=auth_failed';
                        }
                    </script>
                    <p>Authentication failed. Closing window...</p>
                </body>
                </html>
            ", 200, ['Content-Type' => 'text/html']);
        }
    }
}
