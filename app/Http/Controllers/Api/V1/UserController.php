<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function show(Request $request)
    {
        return response()->json($request->user());
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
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

        $filtered = array_filter(
            $validated,
            fn ($value, $column) => Schema::hasColumn('users', $column),
            ARRAY_FILTER_USE_BOTH
        );

        $user->update($filtered);

        return response()->json([
            'status' => 'success',
            'message' => 'Profile updated successfully.',
            'user' => $user->fresh('roles')
        ]);
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        $user = $request->user();
        $file = $request->file('avatar');
        $extension = $file->getClientOriginalExtension();
        $fileName = 'avatar_' . $user->id . '_' . time() . '.' . $extension;

        $path = $file->storeAs('avatars', $fileName, 'public');
        $avatarUrl = url('/storage/' . $path);

        $user->update(['avatar' => $avatarUrl]);

        return response()->json([
            'status' => 'success',
            'message' => 'Avatar updated successfully.',
            'avatar' => $avatarUrl,
            'user' => $user->fresh('roles')
        ]);
    }

    public function updatePassword(Request $request)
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
                'message' => 'The provided current password does not match our records.'
            ], 422);
        }

        $newPassword = $request->input('new_password') ?? $request->input('password');

        $user->update([
            'password' => Hash::make($newPassword)
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Your password has been changed successfully.'
        ]);
    }

    public function destroy(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Administrator accounts cannot be self-deleted. Transfer admin access first.'
            ], 403);
        }

        $user->tokens()->delete();

        try {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        } catch (\Throwable $e) {
            // Ignore stateless errors
        }

        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Your account has been permanently deleted.'
        ]);
    }
}
