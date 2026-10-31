<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // Fetch logged-in user details
    public function show(Request $request)
    {
        return response()->json($request->user());
    }

    // Update Profile Information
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
            'phone' => 'nullable|string|max:20',
            'bio' => 'nullable|string|max:500',
            'avatar' => 'nullable|string|max:1000',
        ]);

        $user->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Profile updated successfully.',
            'user' => $user
        ]);
    }

    // Upload & Save Profile Avatar
    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:5120', // 5MB limit
        ]);

        $user = $request->user();
        $file = $request->file('avatar');
        $extension = $file->getClientOriginalExtension();
        $fileName = 'avatar_' . $user->id . '_' . time() . '.' . $extension;

        // Store file publicly in avatars directory
        $path = $file->storeAs('avatars', $fileName, 'public');
        $avatarUrl = url('/storage/' . $path);

        $user->update(['avatar' => $avatarUrl]);

        return response()->json([
            'status' => 'success',
            'message' => 'Avatar updated successfully.',
            'avatar' => $avatarUrl,
            'user' => $user
        ]);
    }

    // Update Password Securely
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|different:current_password',
        ]);

        // Verify that current password matches database hash
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'The provided current password does not match our records.'
            ], 422);
        }

        // Hash and save new password
        $user->update([
            'password' => Hash::make($request->new_password)
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Your password has been changed successfully.'
        ]);
    }
}
