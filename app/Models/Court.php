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
        // Enterprise flat rate: Rp200.000 / jam (Indoor & Outdoor)
        return 200000.0;
    }
}