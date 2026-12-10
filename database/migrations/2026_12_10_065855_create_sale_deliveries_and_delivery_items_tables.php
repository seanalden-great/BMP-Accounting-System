
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambahkan payment_status dan delivery_status pada sales
        Schema::table('sales', function (Blueprint $table) {
            $table->enum('payment_status', [
                'Belum Dibayar',
                'Dibayar Sebagian',
                'Lunas',
            ])
                ->default('Belum Dibayar')
                ->after('status');

            $table->enum('delivery_status', [
                'Belum Dikirim',
                'Dikirim Sebagian',
                'Terkirim Penuh',
            ])
                ->default('Belum Dikirim')
                ->after('payment_status');
        });

        // 2. Tambahkan delivered_qty pada sale_items
        Schema::table('sale_items', function (Blueprint $table) {
            $table->integer('delivered_qty')
                ->default(0)
                ->after('quantity');
        });

        // 3. Buat tabel header sale_deliveries
        Schema::create('sale_deliveries', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();

            $table->string('sj_number', 100)->unique();

            $table->unsignedBigInteger('contact_id');

            $table->date('delivery_date');

            $table->string('driver_info', 150)->nullable();

            $table->text('notes')->nullable();

            $table->enum('status', [
                'Terkirim',
                'Diretur',
            ])->default('Terkirim');

            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index('contact_id', 'idx_sd_contact');

            $table->index('delivery_date', 'idx_sd_date');
        });

        // 4. Buat tabel detail sale_delivery_items
        Schema::create('sale_delivery_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();

            $table->unsignedBigInteger('sale_delivery_id');

            $table->unsignedBigInteger('sale_id');

            $table->unsignedBigInteger('sale_item_id');

            $table->string('product_sku', 50);

            $table->integer('quantity');

            $table->decimal('hpp_unit', 15, 2)
                ->default(0.00);

            $table->text('warehouse_log')->nullable();

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index(
                'sale_delivery_id',
                'idx_sdi_delivery'
            );

            $table->index(
                'sale_id',
                'idx_sdi_sale'
            );

            $table->index(
                'sale_item_id',
                'idx_sdi_sale_item'
            );

            $table->foreign(
                'sale_delivery_id',
                'fk_sdi_delivery'
            )
                ->references('id')
                ->on('sale_deliveries')
                ->onDelete('cascade');
        });

        // 5. Backfill payment_status dan delivery_status
        DB::statement("
            UPDATE sales
            SET
                payment_status = CASE
                    WHEN status IN ('Tagihan', 'Selesai')
                        OR (total > 0 AND paid_amount >= total - 1)
                        THEN 'Lunas'

                    WHEN status = 'Dibayar Sebagian'
                        OR paid_amount > 0
                        THEN 'Dibayar Sebagian'

                    ELSE 'Belum Dibayar'
                END,

                delivery_status = CASE
                    WHEN status IN (
                        'Pengiriman',
                        'Dibayar Sebagian',
                        'Tagihan',
                        'Selesai'
                    )
                        THEN 'Terkirim Penuh'

                    ELSE 'Belum Dikirim'
                END
        ");

        // 6. Backfill delivered_qty pada sale_items
        DB::statement("
            UPDATE sale_items AS si
            INNER JOIN sales AS s
                ON s.id = si.sale_id
            SET si.delivered_qty = si.quantity
            WHERE s.delivery_status = 'Terkirim Penuh'
        ");
    }

    public function down(): void
    {
        // 1. Hapus tabel detail terlebih dahulu
        Schema::dropIfExists('sale_delivery_items');

        // 2. Hapus tabel header
        Schema::dropIfExists('sale_deliveries');

        // 3. Hapus delivered_qty
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('delivered_qty');
        });

        // 4. Hapus status tambahan pada sales
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn([
                'payment_status',
                'delivery_status',
            ]);
        });
    }
};
