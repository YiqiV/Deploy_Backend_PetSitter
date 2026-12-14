<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RefundController extends Controller
{
    public function index()
    {
        $refunds = Refund::latest()->get();

        return response()->json([
            'success' => true,
            'data' => $refunds
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'payment_id' => 'required',
            'reason' => 'required|string'
        ]);

        $refund = Refund::create([
            'payment_id' => $validated['payment_id'],
            'requested_by' => Auth::id(),
            'reason' => $validated['reason'],
            'amount' => 0,
            'status' => 'pending'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Refund berhasil diajukan',
            'data' => $refund
        ], 201);
    }

    public function approve($id)
    {
        $refund = Refund::findOrFail($id);

        $refund->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Refund disetujui',
            'data' => $refund
        ]);
    }

    public function reject(Request $request, $id)
    {
        $refund = Refund::findOrFail($id);

        $refund->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'admin_note' => $request->admin_note
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Refund ditolak',
            'data' => $refund
        ]);
    }
}