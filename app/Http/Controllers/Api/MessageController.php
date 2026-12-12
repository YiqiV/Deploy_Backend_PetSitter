<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Message;

class MessageController extends Controller
{
    public function index()
    {
        $messages = Message::with([
            'booking',
            'sender'
        ])->get();

        return response()->json([
            'success' => true,
            'data' => $messages
        ]);

    }

    public function store(Request $request)
    {
        $validated = $request->validated([
            'booking_id' => 'required|integer',
            'message' => 'required|string'
        ]);

            $message = Message::create([
                'booking_id' => $validated['booking_id'],
                'sender_id' => auth()->id(),
                'message' => $validated['message']
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pesan berhasil dikirim',
                'data' => $message
            ], 201);
        }
    }

