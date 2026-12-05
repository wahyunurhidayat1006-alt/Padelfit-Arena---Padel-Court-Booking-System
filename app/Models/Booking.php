<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'nomor_booking',
        'customer_id',
        'court_id',
        'trainer_id',
        'tanggal_main',
        'jam_mulai',
        'jam_selesai',
        'durasi',
        'promo_id',
        'is_package_applied',
        'total_biaya_lapangan',
        'total_biaya_layanan',
        'discount_amount',
        'total_fnb',
        'grand_total',
        'status_booking',
        'qr_code_token',
        'checked_in_at',
        'completed_at',
        'cancellation_status',
        'cancellation_reason',
        'alasan_batal',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_main' => 'date',
            'checked_in_at' => 'datetime',
            'completed_at' => 'datetime',
            'total_biaya_lapangan' => 'float',
            'total_biaya_layanan' => 'float',
            'discount_amount' => 'float',
            'grand_total' => 'float',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }
    public function trainer()
    {
        return $this->belongsTo(Trainer::class);
    }

    public function items()
    {
        return $this->hasMany(BookingItem::class);
    }

    public function additionalServices()
    {
        return $this->hasMany(BookingAdditionalService::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function promo()
    {
        return $this->belongsTo(Promo::class);
    }

    public function rescheduleRequests()
    {
        return $this->hasMany(RescheduleRequest::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function statusLogs()
    {
        return $this->hasMany(BookingStatusLog::class);
    }

    // Calculation Attributes
    public function getDpAmountAttribute(): float
    {
        return round($this->grand_total * 0.5);
    }

    public function getTotalPaidAttribute(): float
    {
        return (float) $this->payments()
            ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
            ->sum('jumlah_bayar');
    }

    public function getOutstandingAttribute(): float
    {
        $paid = $this->total_paid;
        return max(0, $this->grand_total - $paid);
    }

    public function isLunas(): bool
    {
        return $this->total_paid >= $this->grand_total && $this->grand_total > 0;
    }

    public function canUploadPelunasan(): bool
    {
        // Allowed if DP is verified (Valid/Berhasil) and outstanding > 0
        $hasVerifiedDp = $this->payments()
            ->where('jenis_pembayaran', 'DP')
            ->whereIn('status_pembayaran', ['Valid', 'Berhasil'])
            ->exists();
        return $hasVerifiedDp && $this->outstanding > 0;
    }
}
