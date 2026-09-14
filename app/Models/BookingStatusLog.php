<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; class BookingStatusLog extends Model { protected $fillable = ['booking_id', 'user_id', 'status_lama', 'status_baru', 'keterangan']; }