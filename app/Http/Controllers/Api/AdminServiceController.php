<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminServiceController extends Controller
{
    private function ensureDefaultServices(): void
    {
        $now = now();
        DB::table('services')->insertOrIgnore([
            [
                'name' => 'Drop-in Visit',
                'description' => 'Perawatan hewan di rumah pemilik.',
                'price' => 75000,
                'facilities' => 'Pemberian makan, kebersihan, bermain',
                'terms' => '1–5 jam · 07.00–17.00',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Pet Care House',
                'description' => 'Tempat perawatan dan menginap yang nyaman.',
                'price' => 100000,
                'facilities' => 'Pengawasan, makan, area bermain',
                'terms' => 'Day Care atau Overnight Stay',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function publicIndex()
    {
        $this->ensureDefaultServices();

        return response()->json([
            'data' => DB::table('services')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'description', 'price', 'facilities', 'terms']),
        ]);
    }

    public function index()
    {
        $this->ensureDefaultServices();

        return response()->json([
            'data' => DB::table('services')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:services,name'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'facilities' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:2000'],
        ]);

        $id = DB::table('services')->insertGetId([
            'name' => $data['name'],
            'price' => $data['price'],
            'description' => $data['description'] ?? null,
            'facilities' => $data['facilities'] ?? null,
            'terms' => $data['terms'] ?? null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Layanan berhasil ditambahkan.',
            'data' => DB::table('services')->find($id),
        ], 201);
    }

    public function update(Request $request, int $service)
    {
        abort_unless(DB::table('services')->where('id', $service)->exists(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('services', 'name')->ignore($service)],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'facilities' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]);

        DB::table('services')->where('id', $service)->update([
            'name' => $data['name'],
            'price' => $data['price'],
            'description' => $data['description'] ?? null,
            'facilities' => $data['facilities'] ?? null,
            'terms' => $data['terms'] ?? null,
            'is_active' => $data['is_active'],
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Layanan berhasil diperbarui.',
            'data' => DB::table('services')->find($service),
        ]);
    }

    public function destroy(int $service)
    {
        $deleted = DB::table('services')->where('id', $service)->delete();
        abort_unless($deleted, 404);

        return response()->json(['message' => 'Layanan berhasil dihapus.']);
    }
}
