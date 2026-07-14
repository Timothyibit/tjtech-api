<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $users = User::orderBy('created_at', 'desc')->get();

        $statuses = ['subscribed', 'unsubscribed', 'bounced'];
        $locations = ['Abuja, Nigeria', 'Lagos, Nigeria', 'London, UK', 'New York, USA', 'Remote'];

        $formattedCustomers = $users->map(function ($user) use ($statuses, $locations) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'location' => $locations[array_rand($locations)],
                'status' => $statuses[array_rand($statuses)],
                'avatar' => [
                    'src' => 'https://api.dicebear.com/9.x/avataaars/svg?seed=' . urlencode($user->name)
                ]
            ];
        });

        return response()->json($formattedCustomers);
    }
}