<?php

namespace App\Models;

use App\Models\User;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pet extends Model
{
    protected $fillable = [
        'owner_id',
        'name',
        'species',
        'breed',
        'age',
        'photo_url',
        'weight',
        'health_notes',
        'care_routine_notes',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:1',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongTo(User::class, 'owner_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

}