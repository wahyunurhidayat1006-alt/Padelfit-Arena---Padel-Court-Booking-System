<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'nomor_invoice',
        'payment_id',
        'booking_id',
        'tanggal_invoice',
        'total_bayar',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_invoice' => 'datetime',
            'total_bayar' => 'float',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}