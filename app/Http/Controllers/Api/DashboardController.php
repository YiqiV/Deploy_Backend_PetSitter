<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Cari booking aktif (status: ongoing)
        $activeBooking = Booking::where('owner_id', $user->id)
            ->where('status', 'ongoing')
            ->with(['pet', 'sitter']) 
            ->first();

        // Cari booking mendatang (status: pending/confirmed)
        $upcomingBooking = Booking::where('owner_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->orderBy('start_date', 'asc')
            ->with(['pet', 'sitter'])
            ->first();

        return response()->json([
            'message' => 'Data dashboard berhasil diambil',
            'data' => [
                'user_name' => $user->name,
                
                'active_booking' => $activeBooking ? [
                    'id' => $activeBooking->id,
                    'pet' => $activeBooking->pet->name,
                    'service' => $activeBooking->service,
                    'date' => $activeBooking->start_date,
                    'time' => $activeBooking->start_time,
                    'endTime' => $activeBooking->end_time,
                ] : null,
                
                'upcoming_booking' => $upcomingBooking ? [
                    'id' => $upcomingBooking->id,
                    'pet' => $upcomingBooking->pet->name,
                    'service' => $upcomingBooking->service,
                    'date' => $upcomingBooking->start_date,
                    'time' => $upcomingBooking->start_time,
                    'sitterName' => $upcomingBooking->sitter->name,
                ] : null,
            ]
        ]);
    }
}