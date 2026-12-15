<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class AdminPaymentController extends Controller
{
    public function index()
    {
        $latestRefunds = DB::table('refunds')
            ->selectRaw('MAX(id) as id, payment_id')
            ->groupBy('payment_id');

        $payments = DB::table('payments')
            ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->leftJoin('pets', 'pets.id', '=', 'bookings.pet_id')
            ->leftJoin('users as owners', 'owners.id', '=', 'bookings.owner_id')
            ->leftJoinSub($latestRefunds, 'latest_refunds', fn ($join) => $join->on('latest_refunds.payment_id', '=', 'payments.id'))
            ->leftJoin('refunds', 'refunds.id', '=', 'latest_refunds.id')
            ->orderByDesc('payments.created_at')
            ->get([
                'payments.id',
                'payments.booking_id',
                'payments.transaction_code',
                'payments.method',
                'payments.amount',
                'payments.status',
                'refunds.status as refund_status',
                'payments.paid_at',
                'payments.created_at',
                'pets.name as pet_name',
                'owners.name as owner_name',
            ]);

        return response()->json(['data' => $payments]);
    }
}
