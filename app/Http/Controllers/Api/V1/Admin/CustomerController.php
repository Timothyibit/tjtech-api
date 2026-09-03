<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Order;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    // 1. Fetch all customers (Real data, no more random arrays!)
    public function index(Request $request)
    {
        // Eager load Spatie roles to avoid N+1 query problems
        $users = User::with('roles')->orderBy('created_at', 'desc')->get();

        $formattedCustomers = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                // Maps to real database columns, with safe fallbacks if they are empty
                'location' => $user->location ?? 'Unknown',
                'status' => $user->status ?? 'active',
                // Plucks the Spatie role, defaults to 'user'
                'role' => $user->roles->first()->name ?? 'user',
                'avatar' => [
                    'src' => $user->avatar ?? 'https://api.dicebear.com/9.x/avataaars/svg?seed=' . urlencode($user->name)
                ]
            ];
        });

        return response()->json($formattedCustomers);
    }

    // 2. Fetch a single customer's profile details
    public function show($id)
    {
        $user = User::with('roles')->findOrFail($id);
        return response()->json($user);
    }

    // 3. Fetch a specific customer's payment history
    public function payments($id)
    {
        $payments = Order::with('items.product')
            ->where('user_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($payments);
    }

    // 4. Handle Spatie Role Changes (Promote/Demote)
    public function updateRole(Request $request, $id)
    {
        $request->validate([
            'role' => 'required|string|in:admin,user'
        ]);

        $user = User::findOrFail($id);
        
        // Spatie's syncRoles instantly replaces old roles with the new one
        $user->syncRoles([$request->role]);

        return response()->json([
            'status' => 'success',
            'message' => "Role successfully updated to {$request->role}"
        ]);
    }

    // 5. Handle Account Suspensions & Activations
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:active,suspended,subscribed,unsubscribed'
        ]);

        $user = User::findOrFail($id);

        // Prevent the admin from suspending themselves
        if (auth()->id() == $user->id && $request->status === 'suspended') {
            return response()->json([
                'status' => 'error',
                'message' => 'You cannot suspend your own active administrator account.'
            ], 403);
        }

        $user->status = $request->status;

        // If suspended, wipe their roles and log them out of all active devices
        if ($request->status === 'suspended') {
            $user->syncRoles([]); 
            $user->tokens()->delete(); 
            
            // Instantly kills their active browser session
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => "Account status updated to {$request->status}"
        ]);
    }

    // 6. Handle Permanent Deletions
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        // Critical safety check: Prevent the admin from accidentally deleting themselves!
        if (auth()->id() == $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'You cannot delete your own active administrator account.'
            ], 403);
        }

        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Customer removed permanently.'
        ]);
    }
}