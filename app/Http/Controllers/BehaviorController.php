<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BehaviorTrackingService;

class BehaviorController extends Controller
{
    public function track(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:view,cart_add,cart_remove,wishlist_add,wishlist_remove',
            'book_id' => 'nullable|string',
        ]);

        (new BehaviorTrackingService())->track($data['action'], $data['book_id'] ?? null);

        return response()->json(['ok' => true]);
    }
}