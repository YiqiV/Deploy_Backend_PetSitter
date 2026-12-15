<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Notifications\PetCareNotification;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RefundController extends Controller
{
    public function index(Request $request)
    {
        $query = Refund::with(['payment.booking.owner', 'payment.booking.pet'])->latest();
        if ($request->user()->role !== 'admin') {
            $query->where('requested_by', $request->user()->id);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'payment_id' => ['required', 'integer', 'exists:payments,id'],
            'reason' => ['required', 'string', 'max:100'],
            'explanation' => ['required', 'string', 'max:700'],
            'proof' => ['required', 'string', 'max:3000000', 'regex:/^data:image\/(jpeg|png|webp);base64,/i'],
            'bank' => ['required', 'string', 'max:60'],
            'account_name' => ['required', 'string', 'max:80'],
            'account_number' => ['required', 'string', 'max:40'],
        ]);

        $payment = Payment::with('booking')
            ->whereKey($data['payment_id'])
            ->whereHas('booking', fn ($query) => $query->where('owner_id', Auth::id()))
            ->firstOrFail();

        if (!preg_match('/^paid\b/i', (string) $payment->status)) {
            throw ValidationException::withMessages(['payment_id' => ['Refund hanya dapat diajukan untuk booking yang sudah dibayar.']]);
        }

        $booking = $payment->booking;
        $refundCutoff = CarbonImmutable::parse($booking->start_date . ' ' . $booking->start_time, 'Asia/Jakarta')->subHour();
        if (CarbonImmutable::now('Asia/Jakarta')->greaterThan($refundCutoff)) {
            throw ValidationException::withMessages(['payment_id' => ['Batas pengajuan refund adalah satu jam sebelum layanan dimulai.']]);
        }

        if ($payment->refund()->whereIn('status', ['pending', 'approved', 'refunded'])->exists()) {
            throw ValidationException::withMessages(['payment_id' => ['Booking ini sudah memiliki pengajuan refund yang sedang diproses.']]);
        }

        $refund = DB::transaction(fn () => Refund::create([
            'payment_id' => $payment->id,
            'requested_by' => Auth::id(),
            'reason' => $data['reason'],
            'explanation' => $data['explanation'],
            'proof' => $data['proof'],
            'bank' => $data['bank'],
            'account_name' => $data['account_name'],
            'account_number' => $data['account_number'],
            'amount' => $payment->amount,
            'status' => 'pending',
        ]));

        User::where('role', 'admin')->get()->each(fn (User $admin) => $admin->notify(new PetCareNotification(
            'refund_requested',
            'Pengajuan refund baru',
            'Pet Owner mengajukan refund untuk booking #' . $booking->id . '.',
            '/admin/refunds'
        )));

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan refund berhasil dikirim dan tersimpan.',
            'data' => $refund->load(['payment.booking.pet']),
        ], 201);
    }

    public function cancel(Request $request, string $id)
    {
        $refund = Refund::whereKey($id)
            ->where('requested_by', $request->user()->id)
            ->where('status', 'pending')
            ->firstOrFail();
        $refund->delete();

        return response()->json(['success' => true, 'message' => 'Pengajuan refund dibatalkan.']);
    }

    public function approve(string $id)
    {
        $refund = Refund::with(['payment.booking.owner', 'payment.booking.pet'])->findOrFail($id);
        if ($refund->status !== 'pending') {
            throw ValidationException::withMessages(['status' => ['Pengajuan refund ini sudah ditindaklanjuti.']]);
        }

        $refund->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);
        $refund->payment->booking->owner?->notify(new PetCareNotification(
            'refund_approved',
            'Refund disetujui',
            'Refund untuk booking ' . ($refund->payment->booking->pet?->name ?? '#' . $refund->payment->booking->id) . ' telah disetujui admin.',
            '/my-booking#bookings'
        ));

        return response()->json(['success' => true, 'message' => 'Refund disetujui.', 'data' => $refund->fresh()]);
    }

    public function reject(Request $request, string $id)
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']]);
        $refund = Refund::with(['payment.booking.owner', 'payment.booking.pet'])->findOrFail($id);
        if ($refund->status !== 'pending') {
            throw ValidationException::withMessages(['status' => ['Pengajuan refund ini sudah ditindaklanjuti.']]);
        }

        $refund->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'admin_note' => $data['admin_note'] ?? null,
        ]);
        $refund->payment->booking->owner?->notify(new PetCareNotification(
            'refund_rejected',
            'Refund ditolak',
            'Refund untuk booking ' . ($refund->payment->booking->pet?->name ?? '#' . $refund->payment->booking->id) . ' ditolak admin.',
            '/my-booking#bookings'
        ));

        return response()->json(['success' => true, 'message' => 'Refund ditolak.', 'data' => $refund->fresh()]);
    }
}
