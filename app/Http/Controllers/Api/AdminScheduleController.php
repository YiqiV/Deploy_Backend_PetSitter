<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminScheduleController extends Controller
{
    public function index()
    {
        $bookings = Booking::with(['owner:id,name,email', 'sitter:id,name,email', 'pet:id,name,species'])
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->get();

        return response()->json(['data' => $bookings]);
    }

    public function capacity()
    {
        $setting = DB::table('petcare_settings')->where('key', 'house_capacity')->first();

        return response()->json([
            'data' => ['capacity' => max(1, (int) ($setting?->value ?? 12))],
        ]);
    }

    public function updateCapacity(Request $request)
    {
        $data = $request->validate([
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $now = now();
        $setting = DB::table('petcare_settings')->where('key', 'house_capacity');
        if ($setting->exists()) {
            $setting->update(['value' => (string) $data['capacity'], 'updated_at' => $now]);
        } else {
            DB::table('petcare_settings')->insert([
                'key' => 'house_capacity',
                'value' => (string) $data['capacity'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return response()->json([
            'message' => 'Kapasitas Pet Care House berhasil disimpan.',
            'data' => ['capacity' => $data['capacity']],
        ]);
    }
}
