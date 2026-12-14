<?php

namespace App\Models;

use App\Models\User;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pet extends Model
{
    protected $fillable = [
    'user_id',
    'name',
    'type',      
    'breed',
    'age',
    'weight',
    'health',
    'behavior',
    'photo',
];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:1',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

}