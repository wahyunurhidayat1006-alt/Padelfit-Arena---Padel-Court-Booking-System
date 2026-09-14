<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model; class CourtPricingRule extends Model { protected $fillable = ['session_name', 'start_time', 'end_time', 'hourly_rate', 'racket_rate', 'pt_rate']; }