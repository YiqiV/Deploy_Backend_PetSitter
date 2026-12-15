<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Message;
use App\Models\Booking;
use App\Notifications\PetCareNotification;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'after_id' => ['sometimes', 'integer', 'min:0'],
        ]);

        $booking = Booking::with('payment')
            ->whereKey($validated['booking_id'])
            ->where(function ($query) use ($user) {
                $query->where('owner_id', $user->id)->orWhere('sitter_id', $user->id);
            })
            ->firstOrFail();

        if (!$booking->canChatNow()) {
            return response()->json(['success' => false, 'message' => 'Chat hanya tersedia selama jadwal booking yang sudah dibayar berlangsung.'], 403);
        }

        $query = Message::with('sender')->where('booking_id', $booking->id);
        if (isset($validated['after_id'])) $query->where('id', '>', $validated['after_id']);

        $messages = $query->orderBy('id')->get();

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
        $booking = Booking::with('payment')->where('id', $validated['booking_id'])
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

        if (!$booking->canChatNow()) {
            return response()->json([
                'success' => false,
                'message' => 'Pesan hanya dapat dikirim selama jadwal booking yang sudah dibayar berlangsung.',
            ], 403);
        }

        $message = Message::create([
            'booking_id' => $booking->id,
            'sender_id' => $user->id,
            'message' => $validated['message']
        ]);

        $recipient = (int) $booking->owner_id === (int) $user->id
            ? $booking->sitter
            : $booking->owner;
        $recipient?->notify(new PetCareNotification(
            'chat_message',
            'Pesan baru dari ' . $user->name,
            mb_strimwidth($validated['message'], 0, 140, '…'),
            '/chat-room?booking=' . $booking->id
        ));

        return response()->json([
            'success' => true,
            'message' => 'Pesan berhasil dikirim.',
            'data' => $message->load('sender')
        ], 201);
    }
}
