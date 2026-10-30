<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;

class BookingController extends Controller
{
    public function index()
    {
        $bookings = Booking::with([
            'owner',
            'sitter',
            'pet',
        ])->get();

        return response()->json([
            'sucess' => true,
            'data' => $bookings
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sitter_id' => 'required',
            'pet_id' => 'required',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'service' => 'required|string',
            'start_time' => 'required',
            'end_time' => 'required',
            'notes' => 'nullable|string',
        ]);

        $booking = Booking::create([
            'owner_id' => auth()->id(),
            'sitter_id' => $validated['sitter_id'],
            'pet_id' => $validated['pet_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'service' => $validated['service'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'status' => 'pending',
            'total_price' => 0,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Booking berhasil dibuat',
            'data' => $booking
        ], 201);
    }

    public function show($id)
    {
        $booking = Booking::with([
            'owner',
            'sitter',
            'pet',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $booking
        ]);
    }

    public function update(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);

        $booking->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Booking berhasil diperbarui',
            'data' => $booking
        ]);
    }

    public function destroy ($id)
    {
        $booking = Booking::findOrFail($id);

        $booking->delete();

        return response()->json([
            'success' => true,
            'message' => 'Booking berhasil dihapus'
        ]);
    }
}