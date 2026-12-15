<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Refund extends Model
{
    protected $fillable = [
        'payment_id',
        'requested_by',
        'reviewed_by',
        'reason',
        'explanation',
        'proof',
        'bank',
        'account_name',
        'account_number',
        'amount',
        'status',
        'admin_note',
        'reviewed_at',
        'refunded_at',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}
