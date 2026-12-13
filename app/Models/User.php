<?php

namespace App\Models;

use App\Models\Pet;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'photo',
        'address',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

     public function pets()
    {
        return $this->hasMany(Pet::class, 'owner_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'owner_id');
    }
    
    public function sitterBookings()
    {
        return $this->hasMany(Booking::class, 'sitter_id');
    }
}

