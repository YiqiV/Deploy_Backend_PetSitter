<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $query = Message::with(['sender'])->latest();
        
        if ($request->has('booking_id')) {
            $query->where('booking_id', $request->booking_id);
        }

        $messages = $query->get();

        return response()->json([
            'success' => true,
            'data' => $messages
        ]);
    }

    public function store(Request $request)
    {
        // Perbaikan: gunakan $request->validate(), bukan validated()
        $validated = $request->validate([
            'booking_id' => 'required|integer|exists:bookings,id',
            'message' => 'required|string'
        ]);

        $message = Message::create([
            'booking_id' => $validated['booking_id'],
            'sender_id' => Auth::id(),
            'message' => $validated['message']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesan berhasil dikirim',
            'data' => $message
        ], 201);
    }
}