<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function updateCoins(Request $request)
    {
        $request->validate([
            'coins' => 'required|integer'
        ]);

        $user = $request->user();
        
        // Either set coins or add to balance based on logic. Let's add them.
        $user->coins += $request->coins;
        $user->save();

        return response()->json([
            'message' => 'Coins updated successfully',
            'total_coins' => $user->coins
        ]);
    }
}
