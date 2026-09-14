<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Court extends Model
{
    protected $fillable = [
        'kode_lapangan',
        'nama_lapangan',
        'jenis',
        'foto',
        'status',
        'catatan',
    ];

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function isMaintenance(): bool
    {
        return strtolower($this->status) === 'maintenance';
    }

    public function isAvailable(): bool
    {
        return strtolower($this->status) === 'aktif';
    }

    public function getHourlyRate(string $time = '09:00'): float
    {
        $hour = (int)substr($time, 0, 2);
        $isIndoor = strtolower($this->jenis) === 'indoor';
        
        // Peak hours pricing
        if ($hour < 15) {
            // 07:00 - 15:00 (Regular)
            return $isIndoor ? 150000 : 120000;
        } elseif ($hour < 18) {
            // 15:00 - 18:00 (Afternoon peak)
            return $isIndoor ? 180000 : 150000;
        } else {
            // 18:00 - 21:00 (Prime peak)
            return $isIndoor ? 220000 : 180000;
        }
    }
}