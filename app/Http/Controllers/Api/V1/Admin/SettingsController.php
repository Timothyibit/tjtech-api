<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function getSecurity(): JsonResponse
    {
        return response()->json([
            'enforce_admin_2fa' => (bool) PlatformSetting::getValue('security.enforce_admin_2fa', false),
        ]);
    }

    public function updateSecurity(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enforce_admin_2fa' => 'required|boolean',
        ]);

        PlatformSetting::setValue(
            'security.enforce_admin_2fa',
            (bool) $validated['enforce_admin_2fa'],
            $request->user()?->id
        );

        return response()->json([
            'status' => 'success',
            'enforce_admin_2fa' => (bool) $validated['enforce_admin_2fa'],
        ]);
    }

    public function getNotifications(Request $request): JsonResponse
    {
        $defaults = [
            'email' => true,
            'desktop' => true,
            'sms' => false,
            'order_alerts' => true,
            'system_security' => true,
            'weekly_digest' => false,
        ];

        $userPrefs = is_array($request->user()?->notification_preferences)
            ? $request->user()->notification_preferences
            : [];

        $globalPrefs = PlatformSetting::getValue('admin.notifications', []);
        if (!is_array($globalPrefs)) {
            $globalPrefs = [];
        }

        return response()->json([
            'preferences' => array_merge($defaults, $globalPrefs, $userPrefs),
        ]);
    }

    public function updateNotifications(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'sometimes|boolean',
            'desktop' => 'sometimes|boolean',
            'sms' => 'sometimes|boolean',
            'order_alerts' => 'sometimes|boolean',
            'system_security' => 'sometimes|boolean',
            'weekly_digest' => 'sometimes|boolean',
        ]);

        $user = $request->user();
        $existing = is_array($user->notification_preferences) ? $user->notification_preferences : [];
        $defaults = [
            'email' => true,
            'desktop' => true,
            'sms' => false,
            'order_alerts' => true,
            'system_security' => true,
            'weekly_digest' => false,
        ];

        $merged = array_merge($defaults, $existing, $validated);
        $user->update(['notification_preferences' => $merged]);
        PlatformSetting::setValue('admin.notifications', $merged, $user->id);

        return response()->json([
            'status' => 'success',
            'preferences' => $merged,
        ]);
    }
}
