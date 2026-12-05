<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'value',
        'minimum_transaction',
        'maximum_discount',
        'start_date',
        'end_date',
        'usage_limit',
        'usage_count',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'minimum_transaction' => 'float',
            'maximum_discount' => 'float',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function usages()
    {
        return $this->hasMany(PromoUsage::class);
    }

    public function isValid(float $amount, ?int $customerId = null): array
    {
        if ($this->status !== 'active') {
            return [
                'valid' => false,
                'message' => 'Kode promo tidak aktif.',
            ];
        }

        $today = now()->toDateString();

        if ($this->start_date && $today < $this->start_date->toDateString()) {
            return [
                'valid' => false,
                'message' => 'Promo belum mulai berlaku.',
            ];
        }

        if ($this->end_date && $today > $this->end_date->toDateString()) {
            return [
                'valid' => false,
                'message' => 'Promo sudah kadaluarsa.',
            ];
        }

        if ($this->usage_limit && $this->usage_count >= $this->usage_limit) {
            return [
                'valid' => false,
                'message' => 'Kuota promo telah habis.',
            ];
        }

        if ($amount < $this->minimum_transaction) {
            return [
                'valid' => false,
                'message' => 'Minimal transaksi untuk promo ini adalah Rp ' .
                    number_format($this->minimum_transaction, 0, ',', '.'),
            ];
        }

        /*
         * Existing generic promo behavior is preserved.
         *
         * This limit belongs to legacy promo compatibility.
         * New Customer 15% is handled separately by BookingService
         * because it has a different once-per-customer rule.
         */
        if ($customerId) {
            $userUsage = $this->usages()
                ->where('customer_id', $customerId)
                ->count();

            if ($userUsage >= 3) {
                return [
                    'valid' => false,
                    'message' => 'Anda telah mencapai batas maksimal penggunaan promo ini.',
                ];
            }
        }

        return [
            'valid' => true,
            'message' => 'Promo berhasil digunakan.',
        ];
    }

    public function calculateDiscount(float $amount): float
    {
        if ($this->type === 'percentage') {
            $discount = ($this->value / 100) * $amount;

            if ($this->maximum_discount && $discount > $this->maximum_discount) {
                $discount = $this->maximum_discount;
            }

            return round($discount);
        }

        return min($this->value, $amount);
    }
}