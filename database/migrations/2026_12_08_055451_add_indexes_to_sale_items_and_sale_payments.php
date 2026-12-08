<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Composite index pada sale_items
        Schema::table('sale_items', function (Blueprint $table) {
            $table->index(
                ['product_sku', 'sale_id'],
                'idx_sale_items_sku_so'
            );
        });

        // 2. Index pada sale_payments
        Schema::table('sale_payments', function (Blueprint $table) {
            $table->index(
                'sale_id',
                'idx_sale_payments_so_id'
            );
        });
    }

    public function down(): void
    {
        // Hapus index pada sale_items
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropIndex('idx_sale_items_sku_so');
        });

        // Hapus index pada sale_payments
        Schema::table('sale_payments', function (Blueprint $table) {
            $table->dropIndex('idx_sale_payments_so_id');
        });
    }
};
