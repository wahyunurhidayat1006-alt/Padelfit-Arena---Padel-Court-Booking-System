<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // 1. Extend additional_services with 'harga' if missing
        if (Schema::hasTable('additional_services') && !Schema::hasColumn('additional_services', 'harga')) {
            Schema::table('additional_services', function (Blueprint $table) {
                $table->decimal('harga', 15, 2)->default(0)->after('nama_layanan');
            });
        }

        // 2. Extend courts with 'foto' if missing
        if (Schema::hasTable('courts') && !Schema::hasColumn('courts', 'foto')) {
            Schema::table('courts', function (Blueprint $table) {
                $table->string('foto')->nullable()->after('jenis');
            });
        }

        // 3. Extend bookings with extra fields
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (!Schema::hasColumn('bookings', 'promo_id')) {
                    $table->unsignedBigInteger('promo_id')->nullable()->after('durasi');
                }
                if (!Schema::hasColumn('bookings', 'discount_amount')) {
                    $table->decimal('discount_amount', 15, 2)->default(0)->after('total_biaya_layanan');
                }
                if (!Schema::hasColumn('bookings', 'qr_code_token')) {
                    $table->string('qr_code_token')->nullable()->unique()->after('status_booking');
                }
                if (!Schema::hasColumn('bookings', 'checked_in_at')) {
                    $table->timestamp('checked_in_at')->nullable()->after('qr_code_token');
                }
                if (!Schema::hasColumn('bookings', 'completed_at')) {
                    $table->timestamp('completed_at')->nullable()->after('checked_in_at');
                }
                if (!Schema::hasColumn('bookings', 'cancellation_status')) {
                    $table->string('cancellation_status')->nullable()->after('completed_at');
                }
                if (!Schema::hasColumn('bookings', 'cancellation_reason')) {
                    $table->text('cancellation_reason')->nullable()->after('cancellation_status');
                }
            });
        }

        // 4. Promos Table
        if (!Schema::hasTable('promos')) {
            Schema::create('promos', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->enum('type', ['percentage', 'fixed'])->default('percentage');
                $table->decimal('value', 15, 2);
                $table->decimal('minimum_transaction', 15, 2)->default(0);
                $table->decimal('maximum_discount', 15, 2)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->integer('usage_limit')->nullable();
                $table->integer('usage_count')->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();
            });
        }

        // 5. Promo Usages Table
        if (!Schema::hasTable('promo_usages')) {
            Schema::create('promo_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('promo_id')->constrained('promos')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
                $table->decimal('discount_applied', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        // 6. Reschedule Requests Table
        if (!Schema::hasTable('reschedule_requests')) {
            Schema::create('reschedule_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
                $table->date('requested_date');
                $table->time('requested_jam_mulai');
                $table->time('requested_jam_selesai');
                $table->foreignId('requested_court_id')->constrained('courts')->cascadeOnDelete();
                $table->text('reason')->nullable();
                $table->enum('status', ['Menunggu', 'Disetujui', 'Ditolak'])->default('Menunggu');
                $table->text('admin_note')->nullable();
                $table->timestamps();
            });
        }

        // 7. Notifications Table
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->text('message');
                $table->string('type')->default('info');
                $table->boolean('is_read')->default(false);
                $table->string('link')->nullable();
                $table->timestamps();
            });
        }

        // 8. Reviews Table
        if (!Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('court_id')->constrained('courts')->cascadeOnDelete();
                $table->integer('rating')->default(5);
                $table->text('comment')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->timestamps();
            });
        }

        // 9. Galleries Table
        if (!Schema::hasTable('galleries')) {
            Schema::create('galleries', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('category')->default('General');
                $table->string('image_url');
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 10. Expenses Table
        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->string('category');
                $table->decimal('amount', 15, 2);
                $table->date('date');
                $table->text('description')->nullable();
                $table->string('attachment')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void {}
};