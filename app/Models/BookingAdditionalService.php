<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingAdditionalService extends Model
{
    protected $table = 'booking_additional_services';

    protected $fillable = [
        'booking_id',
        'additional_service_id',
        'jam_slot',
        'harga_snapshot',
        'qty',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'harga_snapshot' => 'float',
            'subtotal' => 'float',
            'qty' => 'integer',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function additionalService()
    {
        return $this->belongsTo(AdditionalService::class, 'additional_service_id');
    }
}