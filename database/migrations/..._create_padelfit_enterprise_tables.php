<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Roles
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // admin, kasir, pelatih, manager, pelanggan
            $table->timestamps();
        });

        // 2. Users (Bawaan Laravel dimodifikasi)
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // 3. Role User
        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        // 4. Customers
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_pelanggan');
            $table->string('email')->unique();
            $table->string('no_hp');
            $table->text('alamat')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        // 5. Trainers
        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_pelatih');
            $table->string('no_hp');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        // 6. Courts
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->string('kode_lapangan')->unique(); // CRT001 - CRT008
            $table->string('nama_lapangan');
            $table->enum('jenis', ['Indoor', 'Outdoor']);
            $table->enum('status', ['aktif', 'maintenance', 'nonaktif'])->default('aktif');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // 7. Court Pricing Rules
        Schema::create('court_pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('session_name'); // Pagi, Malam
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('hourly_rate', 15, 2);
            $table->decimal('racket_rate', 15, 2);
            $table->decimal('pt_rate', 15, 2);
            $table->timestamps();
        });

        // 8. Packages
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('nama_paket');
            $table->integer('durasi_jam');
            $table->decimal('harga_paket', 15, 2);
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        // 9. Additional Services
        Schema::create('additional_services', function (Blueprint $table) {
            $table->id();
            $table->string('kode_layanan')->unique();
            $table->string('nama_layanan');
            $table->enum('kategori', ['Raket', 'Bola', 'Trainer', 'Lainnya']);
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        // 10. FnB Categories
        Schema::create('fnb_categories', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori'); // Makanan, Minuman, Snack
            $table->timestamps();
        });

        // 11. FnB Products
        Schema::create('fnb_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('fnb_categories')->cascadeOnDelete();
            $table->string('kode_produk')->unique();
            $table->string('nama_produk');
            $table->decimal('harga_jual', 15, 2);
            $table->integer('stok')->default(0);
            $table->enum('status', ['tersedia', 'habis', 'nonaktif'])->default('tersedia');
            $table->timestamps();
        });

        // 12. Bookings
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_booking')->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('court_id')->constrained('courts')->restrictOnDelete();
            $table->date('tanggal_main');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->integer('durasi'); // dalam jam
            $table->boolean('is_package_applied')->default(false);
            $table->decimal('total_biaya_lapangan', 15, 2)->default(0);
            $table->decimal('total_biaya_layanan', 15, 2)->default(0);
            $table->decimal('total_fnb', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->enum('status_booking', ['Menunggu Pembayaran', 'Menunggu Verifikasi', 'Dikonfirmasi', 'Check-in', 'Selesai', 'Batal'])->default('Menunggu Pembayaran');
            $table->text('alasan_batal')->nullable();
            $table->timestamps();
        });

        // 13. Booking Items
        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('court_id')->constrained('courts')->restrictOnDelete();
            $table->time('jam_slot');
            $table->decimal('tarif_jam_snapshot', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        // 14. Booking Additional Services
        Schema::create('booking_additional_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('additional_service_id')->constrained('additional_services')->restrictOnDelete();
            $table->time('jam_slot')->nullable();
            $table->decimal('harga_snapshot', 15, 2);
            $table->integer('qty')->default(1);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        // 15. Booking FnB Items
        Schema::create('booking_fnb_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('fnb_product_id')->constrained('fnb_products')->restrictOnDelete();
            $table->decimal('harga_snapshot', 15, 2);
            $table->integer('qty');
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        // 16. Trainer Schedules
        Schema::create('trainer_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->enum('status', ['dijadwalkan', 'selesai', 'batal'])->default('dijadwalkan');
            $table->timestamps();
        });

        // 17. Payments
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pembayaran')->unique();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->enum('jenis_pembayaran', ['DP', 'Pelunasan']);
            $table->decimal('total_tagihan', 15, 2);
            $table->decimal('jumlah_bayar', 15, 2);
            $table->string('metode_pembayaran'); // Transfer, QRIS, Tunai
            $table->string('bukti_pembayaran')->nullable();
            $table->enum('status_pembayaran', ['Menunggu', 'Berhasil', 'Ditolak'])->default('Menunggu');
            $table->text('alasan_ditolak')->nullable();
            $table->timestamp('tanggal_pembayaran')->nullable();
            $table->timestamps();
        });

        // 18. Invoices
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_invoice')->unique();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->timestamp('tanggal_invoice');
            $table->decimal('total_bayar', 15, 2);
            $table->timestamps();
        });

        // 19. Booking Status Logs
        Schema::create('booking_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_lama');
            $table->string('status_baru');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        // 20. Audit Logs
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aktivitas');
            $table->string('modul');
            $table->unsignedBigInteger('id_data')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('booking_status_logs');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('trainer_schedules');
        Schema::dropIfExists('booking_fnb_items');
        Schema::dropIfExists('booking_additional_services');
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('fnb_products');
        Schema::dropIfExists('fnb_categories');
        Schema::dropIfExists('additional_services');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('court_pricing_rules');
        Schema::dropIfExists('courts');
        Schema::dropIfExists('trainers');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
    }
};
