<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'nomor_pembayaran',
        'booking_id',
        'jenis_pembayaran',
        'total_tagihan',
        'jumlah_bayar',
        'metode_pembayaran',
        'bukti_pembayaran',
        'status_pembayaran',
        'alasan_ditolak',
        'tanggal_pembayaran',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pembayaran' => 'datetime',
            'total_tagihan' => 'float',
            'jumlah_bayar' => 'float',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function isValid(): bool
    {
        return in_array($this->status_pembayaran, ['Valid', 'Berhasil']);
    }

    public function isPending(): bool
    {
        return in_array($this->status_pembayaran, ['Menunggu', 'Menunggu Verifikasi', 'Belum Bayar']);
    }

    public function isRejected(): bool
    {
        return in_array($this->status_pembayaran, ['Ditolak', 'Tidak Valid']);
    }
}