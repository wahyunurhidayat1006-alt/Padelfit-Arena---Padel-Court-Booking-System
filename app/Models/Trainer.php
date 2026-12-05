<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Booking;

class Trainer extends Model
{
    protected $fillable = ['user_id', 'nama_pelatih', 'no_hp', 'status'];

    public function schedules()
    {
        return $this->hasMany(TrainerSchedule::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
