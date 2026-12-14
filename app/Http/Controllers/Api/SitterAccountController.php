<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SitterProfile;
use Illuminate\Http\Request;

class SitterAccountController extends Controller
{
    public function profile(Request $request)
    {
        $user = $request->user();
        $profile = SitterProfile::where('user_id', $user->id)->first();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'photo_url' => $user->photo ? asset('storage/' . $user->photo) : null,
                'bio' => $profile?->bio,
                'city' => $profile?->city,
                'price_per_day' => $profile?->price_per_day,
                'rating' => $profile?->rating ?? 0,
                'is_available' => $profile?->is_available ?? true,
            ],
        ]);
    }
}
