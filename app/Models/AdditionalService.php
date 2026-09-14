<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdditionalService extends Model
{
    protected $fillable = [
        'kode_layanan',
        'nama_layanan',
        'kategori',
        'harga',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'float',
        ];
    }

    public function bookingServices()
    {
        return $this->hasMany(BookingAdditionalService::class);
    }
}