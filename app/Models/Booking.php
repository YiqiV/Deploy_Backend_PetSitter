<?php

namespace App\Models;

use App\Models\Message;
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
}
