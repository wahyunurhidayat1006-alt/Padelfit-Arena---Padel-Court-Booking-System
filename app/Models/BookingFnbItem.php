<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; class BookingFnbItem extends Model { protected $fillable = ['booking_id', 'fnb_product_id', 'harga_snapshot', 'qty', 'subtotal']; }