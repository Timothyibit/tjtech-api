<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Order;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')->orderBy('created_at', 'desc')->get();

        $formattedCustomers = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'location' => $user->location ?? 'Unknown',
                'status' => $user->status ?? 'active',
                'role' => $user->roles->first()->name ?? 'user',
                'created_at' => $user->created_at,
                'provider' => $user->provider,
                'avatar' => [
                    'src' => $user->avatar ?? 'https://api.dicebear.com/9.x/avataaars/svg?seed=' . urlencode($user->name)
                ]
            ];
        });

        return response()->json($formattedCustomers);
    }

    public function show($id)
    {
        $user = User::with('roles')->findOrFail($id);
        return response()->json($user);
    }

    public function payments($id)
    {
        $payments = Order::with('items.product')
            ->where('user_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($payments);
    }

    public function updateRole(Request $request, $id)
    {
        $request->validate([
            'role' => 'required|string|in:admin,user,customer'
        ]);

        $user = User::findOrFail($id);
        Role::firstOrCreate(['name' => $request->role, 'guard_name' => 'web']);
        $user->syncRoles([$request->role]);

        return response()->json([
            'status' => 'success',
            'message' => "Role successfully updated to {$request->role}"
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:active,suspended,subscribed,unsubscribed'
        ]);

        $user = User::findOrFail($id);

        if (auth()->id() == $user->id && $request->status === 'suspended') {
            return response()->json([
                'status' => 'error',
                'message' => 'You cannot suspend your own active administrator account.'
            ], 403);
        }

        if (!Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('status')->default('active');
            });
        }

        $user->status = $request->status;

        if ($request->status === 'suspended') {
            $user->syncRoles([]);
            $user->tokens()->delete();

            try {
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }
            } catch (\Throwable $e) {
                // Ignore session cleanup failures on stateless deployments
            }
        }

        if ($request->status === 'active' && $user->roles()->count() === 0) {
            Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
            $user->assignRole('customer');
        }

        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => "Account status updated to {$request->status}"
        ]);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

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
