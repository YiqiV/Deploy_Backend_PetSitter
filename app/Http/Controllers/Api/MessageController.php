<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Message;
use App\Models\Booking;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Message::with(['sender'])
            ->whereHas('booking', function ($booking) use ($user) {
                $booking->where('owner_id', $user->id)
                    ->orWhere('sitter_id', $user->id);
            });

        if ($request->filled('booking_id')) {
            $query->where('booking_id', $request->booking_id);
        }

        $messages = $query->orderBy('created_at', 'asc')->get();

        return response()->json([
            'success' => true,
            'data' => $messages
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|integer|exists:bookings,id',
            'message' => 'required|string|max:5000'
        ]);

        $user = Auth::user();

        // Pastikan user (Owner atau Sitter) memang bagian dari booking ini
        $booking = Booking::where('id', $validated['booking_id'])
            ->where(function ($query) use ($user) {
                $query->where('owner_id', $user->id)
                    ->orWhere('sitter_id', $user->id);
            })
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak memiliki akses ke percakapan booking ini.'
            ], 403);
        }

        $message = Message::create([
            'booking_id' => $booking->id,
            'sender_id' => $user->id,
            'message' => $validated['message']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesan berhasil dikirim.',
            'data' => $message->load('sender')
        ], 201);
    }
}