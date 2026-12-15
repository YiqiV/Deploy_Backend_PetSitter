<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'role' => ['required', 'string', 'in:pet_owner,pet_sitter,admin'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (!$user) {
            $message = $data['role'] === 'pet_sitter'
                ? 'Email atau akun Pet Sitter belum terdaftar.'
                : 'Email atau akun belum terdaftar.';

            return response()->json(['message' => $message], 404);
        }

        if (!Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        $userRole = $user->role === 'owner' ? 'pet_owner' : $user->role;
        if ($userRole !== $data['role']) {
            throw ValidationException::withMessages([
                'email' => ['Akun ini tidak terdaftar sebagai ' . str_replace('_', ' ', $data['role']) . '.'],
            ]);
        }

        if ($userRole === 'pet_owner' && !$user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Akun Pet Owner ini dinonaktifkan. Hubungi Admin PetCare.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }
}
