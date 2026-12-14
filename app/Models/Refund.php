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
        'amount',
        'status',
        'admin_note',
        'reviewed_at',
        'refunded_at',
    ];
}
