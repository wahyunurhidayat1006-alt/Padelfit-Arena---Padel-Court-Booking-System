<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; class BookingItem extends Model { protected $fillable = ['booking_id', 'court_id', 'jam_slot', 'tarif_jam_snapshot', 'subtotal']; }