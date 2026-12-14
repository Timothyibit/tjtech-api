<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Services\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Laravel\Sanctum\PersonalAccessToken;

class TwoFactorController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    public function __construct(private readonly TotpService $totp)
    {
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $enabled = !is_null($user->two_factor_confirmed_at) && !empty($user->two_factor_secret);
        $pendingSetup = is_null($user->two_factor_confirmed_at) && !empty($user->two_factor_secret);

        $token = $user->currentAccessToken();
        $verifiedForSession = true;
        if ($enabled && $token instanceof PersonalAccessToken) {
            $abilities = $token->abilities ?? [];
            $isPending = in_array('2fa:pending', $abilities, true) && !in_array('*', $abilities, true);
            $verifiedForSession = !$isPending;
        }

        $remainingRecoveryCodes = 0;
        if ($enabled && !empty($user->two_factor_recovery_codes)) {
            try {
                $decoded = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true);
                if (is_array($decoded)) {
                    $remainingRecoveryCodes = count($decoded);
                }
            } catch (\Throwable) {
                $remainingRecoveryCodes = 0;
            }
        }

        $enforcedForAdmin = (bool) PlatformSetting::getValue('security.enforce_admin_2fa', false);

        return response()->json([
            'enabled' => $enabled,
            'pendingSetup' => $pendingSetup,
            'verifiedForSession' => $verifiedForSession,
            'remainingRecoveryCodes' => $remainingRecoveryCodes,
            'enabledAt' => $user->two_factor_confirmed_at?->toIso8601String(),
            'enforcedForAdmin' => $enforcedForAdmin,
            'requiresSetup' => $user->hasRole('admin') && $enforcedForAdmin && !$enabled,
        ]);
    }

    public function setup(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!is_null($user->two_factor_confirmed_at) && !empty($user->two_factor_secret)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Two-factor authentication is already enabled on this account.',
            ], 409);
        }

        $secret = $this->totp->generateSecret();
        $issuer = config('app.name', 'T-J Technologies') ?: 'T-J Technologies';
        $accountName = $user->email ?: $user->username ?: ('user-' . $user->id);
        $otpauthUri = $this->totp->buildOtpAuthUri($secret, $accountName, $issuer);

        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_failed_attempts' => 0,
            'two_factor_locked_until' => null,
        ])->save();

        return response()->json([
            'otpauthUri' => $otpauthUri,
            'manualKey' => $secret,
            'issuer' => $issuer,
            'accountName' => $accountName,
        ]);
    }

    public function confirm(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string',
        ]);

        $user = $request->user();
        if (empty($user->two_factor_secret)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Start 2FA setup before confirming.',
            ], 400);
        }

        if (!is_null($user->two_factor_confirmed_at)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Two-factor authentication is already confirmed.',
            ], 409);
        }

        $secret = Crypt::decryptString($user->two_factor_secret);
        if (!$this->totp->verifyCode($secret, $validated['code'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid 6-digit verification code. Check your device clock and try again.',
            ], 422);
        }

        $plainCodes = $this->totp->generateRecoveryCodes(8);
        $hashedCodes = array_map(fn (string $c) => $this->totp->hashRecoveryCode($c), $plainCodes);

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($hashedCodes)),
            'two_factor_failed_attempts' => 0,
            'two_factor_locked_until' => null,
        ])->save();

        $this->promoteCurrentToken($request);

        return response()->json([
            'enabled' => true,
            'verifiedForSession' => true,
            'recoveryCodes' => $plainCodes,
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string',
        ]);

        $user = $request->user();
        if (is_null($user->two_factor_confirmed_at) || empty($user->two_factor_secret)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Two-factor authentication is not enabled on this account.',
            ], 400);
        }

        if ($user->two_factor_locked_until && now()->lt($user->two_factor_locked_until)) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($user->two_factor_locked_until) / 60));
            return response()->json([
                'status' => 'error',
                'message' => "Too many failed verification attempts. Try again in {$minutes} minute(s).",
            ], 429);
        }

        $secret = Crypt::decryptString($user->two_factor_secret);
        $inputCode = trim($validated['code']);
        $usedRecoveryCode = false;
        $valid = $this->totp->verifyCode($secret, $inputCode);
        $remainingCount = null;

        if (!$valid && !empty($user->two_factor_recovery_codes)) {
            $hashedInput = $this->totp->hashRecoveryCode($inputCode);
            $storedHashes = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true);

            if (is_array($storedHashes)) {
                $matchIndex = null;
                foreach ($storedHashes as $idx => $storedHash) {
                    if (is_string($storedHash) && hash_equals($storedHash, $hashedInput)) {
                        $matchIndex = $idx;
                        break;
                    }
                }

                if ($matchIndex !== null) {
                    $valid = true;
                    $usedRecoveryCode = true;
                    unset($storedHashes[$matchIndex]);
                    $storedHashes = array_values($storedHashes);
                    $remainingCount = count($storedHashes);

                    $user->forceFill([
                        'two_factor_recovery_codes' => Crypt::encryptString(json_encode($storedHashes)),
                    ])->save();
                }
            }
        }

        if (!$valid) {
            $attempts = (int) ($user->two_factor_failed_attempts ?? 0) + 1;
            $lockedUntil = $attempts >= self::MAX_FAILED_ATTEMPTS
                ? now()->addMinutes(self::LOCKOUT_MINUTES)
                : null;

            $user->forceFill([
                'two_factor_failed_attempts' => $attempts,
                'two_factor_locked_until' => $lockedUntil,
            ])->save();

            return response()->json([
                'status' => 'error',
                'message' => $lockedUntil
                    ? 'Too many failed verification attempts. Account 2FA verification locked for 15 minutes.'
                    : 'Invalid authenticator or recovery code.',
            ], $lockedUntil ? 429 : 422);
        }

        $user->forceFill([
            'two_factor_failed_attempts' => 0,
            'two_factor_locked_until' => null,
        ])->save();

        $this->promoteCurrentToken($request);

        if ($remainingCount === null && !empty($user->two_factor_recovery_codes)) {
            $decoded = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true);
            $remainingCount = is_array($decoded) ? count($decoded) : 0;
        }

        return response()->json([
            'verified' => true,
            'usedRecoveryCode' => $usedRecoveryCode,
            'remainingRecoveryCodes' => $remainingCount ?? 0,
        ]);
    }

    public function regenerateRecoveryCodes(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string',
        ]);

        $user = $request->user();
        if (is_null($user->two_factor_confirmed_at) || empty($user->two_factor_secret)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Two-factor authentication is not enabled.',
            ], 400);
        }

        $secret = Crypt::decryptString($user->two_factor_secret);
        if (!$this->totp->verifyCode($secret, $validated['code'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid 6-digit authenticator code.',
            ], 422);
        }

        $plainCodes = $this->totp->generateRecoveryCodes(8);
        $hashedCodes = array_map(fn (string $c) => $this->totp->hashRecoveryCode($c), $plainCodes);

        $user->forceFill([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($hashedCodes)),
        ])->save();

        return response()->json([
            'recoveryCodes' => $plainCodes,
        ]);
    }

    public function disable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string',
        ]);

        $user = $request->user();
        if (is_null($user->two_factor_confirmed_at) || empty($user->two_factor_secret)) {
            return response()->json([
                'enabled' => false,
            ]);
        }

        $enforcedForAdmin = (bool) PlatformSetting::getValue('security.enforce_admin_2fa', false);
        if ($enforcedForAdmin && $user->hasRole('admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Administrator 2FA enforcement is enabled in Admin Security Settings.',
            ], 403);
        }

        $secret = Crypt::decryptString($user->two_factor_secret);
        $inputCode = trim($validated['code']);
        $valid = $this->totp->verifyCode($secret, $inputCode);

        if (!$valid && !empty($user->two_factor_recovery_codes)) {
            $hashedInput = $this->totp->hashRecoveryCode($inputCode);
            $storedHashes = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true);
            if (is_array($storedHashes)) {
                foreach ($storedHashes as $storedHash) {
                    if (is_string($storedHash) && hash_equals($storedHash, $hashedInput)) {
                        $valid = true;
                        break;
                    }
                }
            }
        }

        if (!$valid) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid authenticator or recovery code.',
            ], 422);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_failed_attempts' => 0,
            'two_factor_locked_until' => null,
        ])->save();

        $this->promoteCurrentToken($request);

        return response()->json([
            'enabled' => false,
        ]);
    }

    private function promoteCurrentToken(Request $request): void
    {
        $token = $request->user()?->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->forceFill(['abilities' => ['*']])->save();
        }
    }
}
