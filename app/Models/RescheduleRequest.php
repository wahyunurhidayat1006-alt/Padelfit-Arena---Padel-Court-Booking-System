<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RescheduleRequest extends Model
{
    protected $fillable = [
        'booking_id',
        'requested_date',
        'requested_jam_mulai',
        'requested_jam_selesai',
        'requested_court_id',
        'reason',
        'status',
        'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function court()
    {
        return $this->belongsTo(Court::class, 'requested_court_id');
    }
}