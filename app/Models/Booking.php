<?php

namespace App\Models;

use App\Models\Message;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'owner_id',
        'sitter_id',
        'pet_id',
        'start_date',
        'end_date',
        'service',
        'start_time',
        'end_time',
        'status',
        'total_price',
        'notes',
        'completed_at',
        'rating',
        'review',
        'rated_at',
    ];

    // Relasi ke tabel Pets
    public function pet()
    {
        return $this->belongsTo(Pet::class);
    }

    // Relasi ke tabel Users (sebagai Sitter)
    public function sitter()
    {
        return $this->belongsTo(User::class, 'sitter_id');
    }

    // Relasi ke tabel Owner()
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function messages()
    {
        return$this->hasMany(Message::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function isWithinServiceWindow(): bool
    {
        try {
            $start = CarbonImmutable::parse($this->start_date . ' ' . $this->start_time, 'Asia/Jakarta');
            $end = CarbonImmutable::parse($this->end_date . ' ' . $this->end_time, 'Asia/Jakarta');
        } catch (\Throwable) {
            return false;
        }

        $now = CarbonImmutable::now('Asia/Jakarta');
        return $now->greaterThanOrEqualTo($start) && $now->lessThan($end);
    }

    public function isPaid(): bool
    {
        $payment = $this->relationLoaded('payment') ? $this->payment : $this->payment()->first();
        return preg_match('/^paid\b/i', (string) $payment?->status) === 1;
    }

    public function effectiveStatus(): string
    {
        $status = (string) $this->status;
        $normalized = strtolower($status);

        if (in_array($normalized, ['cancelled', 'completed', 'complete', 'expired', 'refund in progress', 'refund approved', 'refund returned'], true)) {
            return $status;
        }

        if (in_array($normalized, ['upcoming', 'active'], true) && $this->isPaid()) {
            try {
                $end = CarbonImmutable::parse($this->end_date . ' ' . $this->end_time, 'Asia/Jakarta');
            } catch (\Throwable) {
                return $status;
            }

            $now = CarbonImmutable::now('Asia/Jakarta');
            if ($now->greaterThanOrEqualTo($end)) {
                return 'Completed';
            }
            if ($this->isWithinServiceWindow()) {
                return 'Active';
            }
            if ($normalized === 'active') {
                return 'Upcoming';
            }
        }

        return $status;
    }

    public function canChatNow(): bool
    {
        return $this->isPaid()
            && $this->isWithinServiceWindow()
            && in_array(strtolower((string) $this->status), ['upcoming', 'active'], true);
    }
}
