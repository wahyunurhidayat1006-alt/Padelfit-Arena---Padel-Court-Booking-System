<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('status_pembayaran', [
                'Menunggu',
                'Menunggu Verifikasi',
                'Berhasil',
                'Ditolak',
            ])->default('Menunggu')->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('status_pembayaran', [
                'Menunggu',
                'Berhasil',
                'Ditolak',
            ])->default('Menunggu')->change();
        });
    }
};
