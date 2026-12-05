<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_usages', function (Blueprint $table) {
            $table->unique(
                ['promo_id', 'customer_id'],
                'promo_usages_promo_customer_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('promo_usages', function (Blueprint $table) {
            $table->dropUnique('promo_usages_promo_customer_unique');
        });
    }
};