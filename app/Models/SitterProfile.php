<?php

namespace App\Models;

use App\Models\User;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Model;

class SitterProfile extends Model
{
    protected $fillable = [
        'user_id',
        'bio',
        'city',
        'price_per_day',
        'rating',
        'is_available',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'sitter_id');
    }
    
}
