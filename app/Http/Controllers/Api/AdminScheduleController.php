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
        $bookings = Booking::with(['owner:id,name,email', 'sitter:id,name,email', 'pet:id,name,type', 'payment.refund'])
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->get();

        $bookings->each(function (Booking $booking) {
            $refundStatus = strtolower((string) $booking->payment?->refund?->status);
            $status = match ($refundStatus) {
                'pending', 'approved' => 'Refund',
                'refunded' => 'Cancelled',
                default => $booking->effectiveStatus(),
            };
            $booking->setAttribute('status', $status);
        });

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
        DB::table('petcare_settings')->updateOrInsert(
            ['key' => 'house_capacity'],
            ['value' => (string) $data['capacity'], 'updated_at' => $now, 'created_at' => $now]
        );

        return response()->json([
            'message' => 'Kapasitas Pet Care House berhasil disimpan.',
            'data' => ['capacity' => $data['capacity']],
        ]);
    }
}
