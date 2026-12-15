<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    private function payload($user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => $user->address,
            'photo_url' => $user->photo ? '/storage/' . $user->photo : null,
            'pets_count' => $user->pets()->count(),
            'bookings_count' => $user->bookings()->count(),
            'active_chats_count' => 0,  // ganti setelah modul chat jadi
        ];
    }

    public function show(Request $request)
    {
        return response()->json(['data' => $this->payload($request->user())]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'  => 'sometimes|required|string|max:70',
            'email' => 'sometimes|required|email|max:120|unique:users,email,' . $user->id,
            'phone' => 'sometimes|nullable|string|max:30',
            'address' => 'sometimes|nullable|string|max:1000',
            'photo' => 'sometimes|image|max:5120',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('profiles', 'public');
        }

        $user->update($data);

        return response()->json(['data' => $this->payload($user->fresh())]);
    }
}
