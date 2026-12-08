<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Index pada tabel sales
        Schema::table('sales', function (Blueprint $table) {
            $table->index(
                ['status', 'date'],
                'idx_sales_status_date'
            );

            $table->index(
                ['status', 'due_date'],
                'idx_sales_status_due'
            );
        });

        // 2. Index pada tabel purchases
        Schema::table('purchases', function (Blueprint $table) {
            $table->index(
                ['status', 'date'],
                'idx_purchases_status_date'
            );

            $table->index(
                ['status', 'due_date'],
                'idx_purchases_status_due'
            );
        });

        // 3. Index pada tabel expenses
        Schema::table('expenses', function (Blueprint $table) {
            $table->index('date', 'idx_expenses_date');
        });

        // 4. Index pada tabel journals
        Schema::table('journals', function (Blueprint $table) {
            $table->index('date', 'idx_journals_date');
        });

        // 5. Index pada tabel journal_entries
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->index(
                ['account_code', 'journal_id'],
                'idx_journal_entries_acc_jrn'
            );
        });

        // 6. Index pada tabel product_stocks
        Schema::table('product_stocks', function (Blueprint $table) {
            $table->index('product_sku', 'idx_product_stocks_sku');
        });
    }

    public function down(): void
    {
        // Hapus index pada tabel sales
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('idx_sales_status_date');
            $table->dropIndex('idx_sales_status_due');
        });

        // Hapus index pada tabel purchases
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropIndex('idx_purchases_status_date');
            $table->dropIndex('idx_purchases_status_due');
        });

        // Hapus index pada tabel expenses
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('idx_expenses_date');
        });

        // Hapus index pada tabel journals
        Schema::table('journals', function (Blueprint $table) {
            $table->dropIndex('idx_journals_date');
        });

        // Hapus index pada tabel journal_entries
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropIndex('idx_journal_entries_acc_jrn');
        });

        // Hapus index pada tabel product_stocks
        Schema::table('product_stocks', function (Blueprint $table) {
            $table->dropIndex('idx_product_stocks_sku');
        });
    }
};
