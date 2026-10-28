<?php

namespace App\Models;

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
        return $this->belongsTo(User::class, 'owner_id');
    }
}
