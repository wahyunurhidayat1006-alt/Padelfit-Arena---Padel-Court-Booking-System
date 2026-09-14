<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; class TrainerSchedule extends Model { protected $fillable = ['booking_id', 'trainer_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'status']; }