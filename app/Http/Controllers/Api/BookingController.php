<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{
    public function index()
    {
        $bookings = Booking::with(['owner', 'sitter', 'pet'])->latest()->get();
        return response()->json(['success' => true, 'data' => $bookings]);
    }

    public function sitterBookings()
    {
        $bookings = Auth::user()->sitterBookings()->with(['owner', 'pet'])->latest()->get();
        return response()->json(['success' => true, 'data' => $bookings]);
    }

    public function ownerBookings()
    {
        $bookings = Auth::user()->bookings()->with(['sitter', 'pet'])->latest()->get();
        return response()->json(['success' => true, 'data' => $bookings]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sitter_id' => 'required|exists:users,id',
            'pet_id' => 'required|exists:pets,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'service' => 'required|string',
            'start_time' => 'required',
            'end_time' => 'required',
            'notes' => 'nullable|string',
        ]);

        $booking = Booking::create([
            'owner_id' => Auth::id(),
            'sitter_id' => $validated['sitter_id'],
            'pet_id' => $validated['pet_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'service' => $validated['service'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'status' => 'Upcoming', 
            'total_price' => 0,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => 'Booking berhasil dibuat', 'data' => $booking], 201);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:Upcoming,Active,Complete,Cancelled']);
        $booking = Booking::findOrFail($id);
        $booking->status = $request->status;
        $booking->save();
        return response()->json(['success' => true, 'message' => 'Status berhasil diperbarui', 'data' => $booking]);
    }

    public function updateNotes(Request $request, $id)
    {
        $request->validate(['notes' => 'required|string']);
        $booking = Booking::findOrFail($id);

        $newNote = "[" . date('H:i') . "] " . $request->notes;
        $booking->notes = $booking->notes ? $booking->notes . "\n\n" . $newNote : $newNote;
        
        $booking->save();
        return response()->json(['success' => true, 'message' => 'Catatan disimpan']);
    }

    public function show($id)
    {
        $booking = Booking::with(['owner', 'sitter', 'pet'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $booking]);
    }

    public function update(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);
        $booking->update($request->all());
        return response()->json(['success' => true, 'message' => 'Booking diperbarui', 'data' => $booking]);
    }

    public function destroy($id)
    {
        $booking = Booking::findOrFail($id);
        $booking->delete();
        return response()->json(['success' => true, 'message' => 'Booking dihapus']);
    }
}