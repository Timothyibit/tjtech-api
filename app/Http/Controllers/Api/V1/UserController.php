<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $user->load('roles');
            if (!empty($user->avatar)) {
                $user->avatar = MediaUrl::normalize($user->avatar);
            }
        }
        return response()->json($user);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($request->filled('email') && strtolower(trim((string) $request->input('email'))) !== strtolower((string) $user->email)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Direct email modification is disabled. Use the verified email change flow to update your Login ID.',
            ], 422);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'phone' => 'nullable|string|max:20',
            'bio' => 'nullable|string|max:500',
            'avatar' => 'nullable|string|max:1000',
        ]);

        $filtered = [];
        foreach ($validated as $column => $value) {
            if (Schema::hasColumn('users', $column)) {
                $filtered[$column] = $value;
            }
        }

        // Preserve explicit avatar removal when client sends avatar: null
        if ($request->exists('avatar') && $request->input('avatar') === null && Schema::hasColumn('users', 'avatar')) {
            $filtered['avatar'] = null;
        }

        $user->update($filtered);
        $fresh = $user->fresh('roles');
        if ($fresh && !empty($fresh->avatar)) {
            $fresh->avatar = MediaUrl::normalize($fresh->avatar);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Profile updated successfully.',
            'user' => $fresh,
        ]);
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        $user = $request->user();
        $file = $request->file('avatar');
        $extension = $file->getClientOriginalExtension() ?: 'png';
        $fileName = 'avatar_' . $user->id . '_' . time() . '.' . $extension;

        $disk = MediaUrl::publicDisk();
        $path = $file->storeAs('avatars', $fileName, $disk);
        if ($disk === 'r2') {
            try {
                Storage::disk('r2')->setVisibility($path, 'public');
            } catch (\Throwable) {
                // Ignore if bucket enforces object-level public access via policy
            }
        }

        $avatarUrl = MediaUrl::urlFor($path, $disk);
        $user->update(['avatar' => $avatarUrl]);

        $fresh = $user->fresh('roles');
        if ($fresh) {
            $fresh->avatar = $avatarUrl;
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Avatar updated successfully.',
            'avatar' => $avatarUrl,
            'user' => $fresh,
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'nullable|required_without:password|string|min:8|different:current_password',
            'password' => 'nullable|required_without:new_password|string|min:8|different:current_password|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'The provided current password does not match our records.',
            ], 422);
        }

        $newPassword = $request->input('new_password') ?? $request->input('password');
        $user->update([
            'password' => Hash::make($newPassword),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Your password has been changed successfully.',
        ]);
    }

    public function requestEmailChange(Request $request): JsonResponse
    {
        $user = $request->user();

        $rules = [
            'new_email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ];
        if (!empty($user->password)) {
            $rules['current_password'] = 'required|string';
        }

        $validated = $request->validate($rules);

        if (!empty($user->password) && !Hash::check((string) $request->input('current_password'), $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Current password verification failed.',
            ], 422);
        }

        $newEmail = strtolower(trim($validated['new_email']));
        if ($newEmail === strtolower((string) $user->email)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please enter a different email address.',
            ], 422);
        }

        $rawToken = Str::random(48);
        $user->forceFill([
            'pending_email' => $newEmail,
            'pending_email_token' => hash('sha256', $rawToken),
            'pending_email_expires_at' => now()->addMinutes(30),
        ])->save();

        $frontendBase = rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/');
        $verifyLink = "{$frontendBase}/dashboard/settings?email_verify=" . urlencode($rawToken);

        try {
            Mail::raw(
                "Hello {$user->name},\n\nConfirm changing your T-J Technologies Login ID email to {$newEmail} by opening:\n{$verifyLink}\n\nThis link expires in 30 minutes.",
                function ($msg) use ($newEmail) {
                    $msg->to($newEmail)->subject('Confirm your T-J Technologies Login ID email change');
                }
            );
        } catch (\Throwable $e) {
            Log::warning('[EmailChange] Mail dispatch failed: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => "Verification link dispatched to {$newEmail}. Open it within 30 minutes to finalize your Login ID change.",
            'pending_email' => $newEmail,
        ]);
    }

    public function confirmEmailChange(Request $request, ?string $token = null): JsonResponse
    {
        $rawToken = trim((string) ($token ?? $request->input('token', '')));
        if ($rawToken === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Verification token is required.',
            ], 422);
        }

        $hashed = hash('sha256', $rawToken);
        $user = User::where('pending_email_token', $hashed)
            ->where('pending_email_expires_at', '>', now())
            ->first();

        if (!$user || empty($user->pending_email)) {
            return response()->json([
                'status' => 'error',
                'message' => 'This verification link is invalid or has expired.',
            ], 422);
        }

        if (User::where('email', $user->pending_email)->where('id', '!=', $user->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'That email address is already registered to another account.',
            ], 409);
        }

        $newEmail = $user->pending_email;
        $user->forceFill([
            'email' => $newEmail,
            'email_verified_at' => now(),
            'pending_email' => null,
            'pending_email_token' => null,
            'pending_email_expires_at' => null,
        ])->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Your Login ID email has been updated and verified.',
            'user' => $user->fresh('roles'),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasRole('admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Administrator accounts cannot be self-deleted. Transfer admin access first.',
            ], 403);
        }

        $user->tokens()->delete();

        try {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        } catch (\Throwable) {
            // Ignore stateless errors
        }

        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Your account has been permanently deleted.',
        ]);
    }
}
