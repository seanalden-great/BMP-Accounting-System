<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom discount pada purchase_items
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->decimal('discount', 15, 2)
                ->default(0)
                ->after('price');
        });

        // 2. Tambah total_discount dan paid_amount pada purchases
        Schema::table('purchases', function (Blueprint $table) {
            $table->decimal('total_discount', 15, 2)
                ->default(0)
                ->after('total_tax');

            $table->decimal('paid_amount', 15, 2)
                ->default(0)
                ->after('total');
        });

        // 3. Sinkronisasi data lama yang sudah lunas
        DB::table('purchases')
            ->where('status', 'Tagihan')
            ->update([
                'paid_amount' => DB::raw('total'),
            ]);

        // 4. Buat tabel purchase_payments
        Schema::create('purchase_payments', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('purchase_id');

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

            $table->index(
                'purchase_id',
                'idx_purchase_payments_purchase_id'
            );
        });
    }

    public function down(): void
    {
        // Hapus tabel riwayat pembayaran pembelian
        Schema::dropIfExists('purchase_payments');

        // Hapus kolom pada purchases
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn([
                'total_discount',
                'paid_amount',
            ]);
        });

        // Hapus kolom pada purchase_items
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn('discount');
        });
    }
};
