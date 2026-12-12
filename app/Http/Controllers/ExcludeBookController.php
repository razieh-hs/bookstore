<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserExcludedBook;
use Illuminate\Support\Facades\Cache;

class ExcludeBookController extends Controller
{
    public function toggle(Request $request)
    {
        $data = $request->validate(['book_id' => 'required|string']);
        $userId = auth()->id();

        $existing = UserExcludedBook::where('user_id', $userId)
            ->where('book_id', $data['book_id'])
            ->first();

        if ($existing) {
            $existing->delete();
            $excluded = false;
        } else {
            UserExcludedBook::create([
                'user_id' => $userId,
                'book_id' => $data['book_id'],
            ]);
            $excluded = true;
        }

        Cache::forget('recommender_model_v3');

        return response()->json(['ok' => true, 'excluded' => $excluded]);
    }
}