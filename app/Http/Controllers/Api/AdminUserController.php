<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SitterProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function owners(Request $request)
    {
        $owners = User::query()
            ->whereIn('role', ['pet_owner', 'owner'])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'address', 'role', 'is_active', 'created_at'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'role' => 'pet_owner',
                'is_active' => (bool) $user->is_active,
                'created_at' => $user->created_at,
            ]);

        return response()->json(['data' => $owners]);
    }

    public function updateOwnerStatus(Request $request, User $user)
    {
        abort_unless(in_array($user->role, ['pet_owner', 'owner'], true), 404);

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user->is_active = (bool) $data['is_active'];
        $user->save();

        if (!$user->is_active) {
            $user->tokens()->delete();
        }

        return response()->json([
            'message' => $user->is_active ? 'Akun Pet Owner diaktifkan.' : 'Akun Pet Owner dinonaktifkan.',
            'data' => ['id' => $user->id, 'is_active' => $user->is_active],
        ]);
    }

    public function sitters(Request $request)
    {
        $sitters = User::query()
            ->where('role', 'pet_sitter')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'photo', 'role', 'created_at']);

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
            'photo_url' => $user->photo ? '/storage/' . $user->photo : null,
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
            'bio' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:100'],
            'price_per_day' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $photoPath = $request->file('photo')?->store('sitters', 'public');

        try {
            $sitter = DB::transaction(function () use ($data, $photoPath) {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'role' => 'pet_sitter',
                    'photo' => $photoPath,
                ]);

                SitterProfile::create([
                    'user_id' => $user->id,
                    'bio' => $data['bio'] ?? null,
                    'city' => $data['city'] ?? null,
                    'price_per_day' => $data['price_per_day'] ?? 0,
                    'is_available' => true,
                ]);

                return $user;
            });
        } catch (\Throwable $error) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $error;
        }

        return response()->json([
            'message' => 'Akun Pet Sitter berhasil dibuat.',
            'data' => [
                'id' => $sitter->id,
                'name' => $sitter->name,
                'email' => $sitter->email,
                'phone' => $sitter->phone,
                'role' => $sitter->role,
                'photo_url' => $sitter->photo ? '/storage/' . $sitter->photo : null,
                'profile' => [
                    'bio' => $data['bio'] ?? null,
                    'city' => $data['city'] ?? null,
                    'price_per_day' => $data['price_per_day'] ?? 0,
                    'rating' => 0,
                    'is_available' => true,
                ],
            ],
        ], 201);
    }

    public function updateSitter(Request $request, User $user)
    {
        abort_unless($user->role === 'pet_sitter', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:100'],
            'price_per_day' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'is_available' => ['required', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $oldPhotoPath = $user->photo;
        $newPhotoPath = $request->file('photo')?->store('sitters', 'public');

        try {
            DB::transaction(function () use ($user, $data, $newPhotoPath) {
                $user->name = $data['name'];
                $user->email = $data['email'];
                if (!empty($data['password'])) {
                    $user->password = Hash::make($data['password']);
                }
                if ($newPhotoPath) {
                    $user->photo = $newPhotoPath;
                }
                $user->save();

                SitterProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'bio' => $data['bio'] ?? null,
                        'city' => $data['city'] ?? null,
                        'price_per_day' => $data['price_per_day'] ?? 0,
                        'is_available' => $data['is_available'],
                    ]
                );
            });
        } catch (\Throwable $error) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $error;
        }

        if ($newPhotoPath && $oldPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        $user->refresh();
        $profile = SitterProfile::where('user_id', $user->id)->first();

        return response()->json([
            'message' => 'Akun Pet Sitter berhasil diperbarui.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'photo_url' => $user->photo ? '/storage/' . $user->photo : null,
                'profile' => $profile,
            ],
        ]);
    }

    public function destroySitter(User $user)
    {
        abort_unless($user->role === 'pet_sitter', 404);

        // Preserve booking/payment history instead of cascading deletes.
        $user->is_active = false;
        $user->save();
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Akun Pet Sitter dihapus dari daftar aktif. Riwayat booking tetap tersimpan.',
        ]);
    }
}
