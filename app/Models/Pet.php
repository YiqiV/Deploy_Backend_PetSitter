<?php

namespace App\Models;

use App\Models\User;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Model;

class Pet extends Model
{
    protected $fillable = [
        'owner_id',
        'name',
        'species',
        'breed',
        'age',
        'photo_url',
        'notes',
        'weight',
        'personality',
        'special_needs',
        'feeding',
        'medication',
        'allergies',
    ];

    public function owner()
    {
        return $this->belongTo(User::class, 'owner_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

}