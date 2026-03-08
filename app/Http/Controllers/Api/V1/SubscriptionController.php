<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Subscription;
use Carbon\Carbon;

class SubscriptionController extends Controller
{
    public function verify(Request $request)
    {
        $request->validate([
            'plan_name' => 'required|string',
            'duration_months' => 'required|integer',
        ]);

        $user = $request->user();

        // In a real app, verify receipt with Apple/Google. Here we simulate.
        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_name' => $request->plan_name,
            'start_date' => Carbon::now(),
            'end_date' => Carbon::now()->addMonths($request->duration_months),
            'status' => 'active',
        ]);

        $user->update(['is_pro' => true]);

        return response()->json([
            'message' => 'Subscription verified successfully',
            'subscription' => $subscription,
            'is_pro' => true
        ]);
    }
}
