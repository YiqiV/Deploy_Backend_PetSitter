<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SitterProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function owners(Request $request)
    {
        $owners = User::query()
            ->whereIn('role', ['pet_owner', 'owner'])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'role', 'created_at'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => 'pet_owner',
                'created_at' => $user->created_at,
            ]);

        return response()->json(['data' => $owners]);
    }

    public function sitters(Request $request)
    {
        $sitters = User::query()
            ->where('role', 'pet_sitter')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'role', 'created_at']);

        $profiles = SitterProfile::query()
            ->whereIn('user_id', $sitters->pluck('id'))
            ->get(['user_id', 'bio', 'city', 'price_per_day', 'rating', 'is_available'])
            ->keyBy('user_id');

        $data = $sitters->map(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'created_at' => $user->created_at,
            'profile' => $profiles->get($user->id),
        ]);

        return response()->json(['data' => $data]);
    }

    public function storeSitter(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'city' => ['nullable', 'string', 'max:100'],
            'price_per_day' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
        ]);

        $sitter = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'pet_sitter',
            ]);

            SitterProfile::create([
                'user_id' => $user->id,
                'city' => $data['city'] ?? null,
                'price_per_day' => $data['price_per_day'] ?? 0,
                'is_available' => true,
            ]);

            return $user;
        });

        return response()->json([
            'message' => 'Akun Pet Sitter berhasil dibuat.',
            'data' => [
                'id' => $sitter->id,
                'name' => $sitter->name,
                'email' => $sitter->email,
                'phone' => $sitter->phone,
                'role' => $sitter->role,
                'profile' => [
                    'city' => $data['city'] ?? null,
                    'price_per_day' => $data['price_per_day'] ?? 0,
                    'rating' => 0,
                    'is_available' => true,
                ],
            ],
        ], 201);
    }
}
