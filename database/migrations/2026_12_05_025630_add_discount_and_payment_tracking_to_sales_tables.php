<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom discount pada sale_items
        Schema::table('sale_items', function (Blueprint $table) {
            $table->decimal('discount', 15, 2)
                ->default(0)
                ->after('price');
        });

        // 2. Tambah total_discount dan paid_amount pada sales
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('total_discount', 15, 2)
                ->default(0)
                ->after('total_tax');

            $table->decimal('paid_amount', 15, 2)
                ->default(0)
                ->after('total');
        });

        // 3. Sinkronisasi data lama untuk transaksi berstatus Tagihan
        DB::table('sales')
            ->where('status', 'Tagihan')
            ->update([
                'paid_amount' => DB::raw('total'),
            ]);

        // 4. Buat tabel sale_payments
        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('sale_id');

            $table->date('date');

            $table->string('payment_account_code', 50);

            $table->decimal('amount', 15, 2);

            $table->string('payment_type', 30)
                ->default('Pelunasan');

            $table->string('reference_no', 100)
                ->nullable();

            $table->string('notes', 255)
                ->nullable();

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->index('sale_id', 'idx_sale_payments_sale_id');
        });
    }

    public function down(): void
    {
        // Hapus tabel riwayat pembayaran
        Schema::dropIfExists('sale_payments');

        // Hapus kolom pada sales
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn([
                'total_discount',
                'paid_amount',
            ]);
        });

        // Hapus kolom pada sale_items
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('discount');
        });
    }
};
