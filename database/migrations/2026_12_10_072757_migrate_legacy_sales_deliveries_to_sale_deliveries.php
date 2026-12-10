
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // public function up(): void
    // {
    //     DB::transaction(function () {
    //         // 1. Pindahkan header riwayat Surat Jalan dari sales ke sale_deliveries
    //         DB::statement("
    //             INSERT IGNORE INTO sale_deliveries (
    //                 sj_number,
    //                 contact_id,
    //                 delivery_date,
    //                 driver_info,
    //                 notes,
    //                 status,
    //                 created_at,
    //                 updated_at
    //             )
    //             SELECT
    //                 CASE
    //                     WHEN s.notes IS NOT NULL
    //                         AND LOCATE('[No. SJ:', s.notes) > 0
    //                         AND TRIM(
    //                             SUBSTRING_INDEX(
    //                                 SUBSTRING_INDEX(s.notes, '[No. SJ:', -1),
    //                                 ']', 1
    //                             )
    //                         ) <> ''
    //                     THEN LEFT(
    //                         TRIM(
    //                             SUBSTRING_INDEX(
    //                                 SUBSTRING_INDEX(s.notes, '[No. SJ:', -1),
    //                                 ']', 1
    //                             )
    //                         ),
    //                         100
    //                     )
    //                     ELSE CONCAT('SJ-LEGACY-', LPAD(s.id, 4, '0'))
    //                 END AS sj_number,
    //                 s.contact_id,
    //                 s.date AS delivery_date,
    //                 NULL AS driver_info,
    //                 s.notes,
    //                 'Terkirim' AS status,
    //                 NOW(),
    //                 NOW()
    //             FROM sales s
    //             WHERE s.delivery_status = 'Terkirim Penuh'
    //                 AND NOT EXISTS (
    //                     SELECT 1
    //                     FROM sale_delivery_items sdi
    //                     WHERE sdi.sale_id = s.id
    //                 )
    //         ");

    //         // 2. Pindahkan rincian barang dari sale_items ke sale_delivery_items
    //         DB::statement("
    //             INSERT INTO sale_delivery_items (
    //                 sale_delivery_id,
    //                 sale_id,
    //                 sale_item_id,
    //                 product_sku,
    //                 quantity,
    //                 hpp_unit,
    //                 warehouse_log,
    //                 created_at,
    //                 updated_at
    //             )
    //             SELECT
    //                 sd.id AS sale_delivery_id,
    //                 s.id AS sale_id,
    //                 si.id AS sale_item_id,
    //                 si.product_sku,
    //                 CASE
    //                     WHEN si.delivered_qty > 0
    //                     THEN si.delivered_qty
    //                     ELSE si.quantity
    //                 END AS quantity,
    //                 COALESCE(p.hpp, 0) AS hpp_unit,
    //                 s.notes AS warehouse_log,
    //                 NOW(),
    //                 NOW()
    //             FROM sales s
    //             JOIN sale_items si
    //                 ON si.sale_id = s.id
    //             JOIN sale_deliveries sd
    //                 ON sd.sj_number = (
    //                     CASE
    //                         WHEN s.notes IS NOT NULL
    //                             AND LOCATE('[No. SJ:', s.notes) > 0
    //                             AND TRIM(
    //                                 SUBSTRING_INDEX(
    //                                     SUBSTRING_INDEX(s.notes, '[No. SJ:', -1),
    //                                     ']', 1
    //                                 )
    //                             ) <> ''
    //                         THEN LEFT(
    //                             TRIM(
    //                                 SUBSTRING_INDEX(
    //                                     SUBSTRING_INDEX(s.notes, '[No. SJ:', -1),
    //                                     ']', 1
    //                                 )
    //                             ),
    //                             100
    //                         )
    //                         ELSE CONCAT('SJ-LEGACY-', LPAD(s.id, 4, '0'))
    //                     END
    //                 )
    //             LEFT JOIN products p
    //                 ON p.sku = si.product_sku
    //             WHERE s.delivery_status = 'Terkirim Penuh'
    //                 AND NOT EXISTS (
    //                     SELECT 1
    //                     FROM sale_delivery_items sdi
    //                     WHERE sdi.sale_item_id = si.id
    //                 )
    //         ");
    //     });
    // }

    public function up(): void
    {
        DB::statement("
        INSERT IGNORE INTO sale_deliveries (
            sj_number,
            contact_id,
            delivery_date,
            driver_info,
            notes,
            status,
            created_at,
            updated_at
        )
        SELECT
            CASE
                WHEN s.notes IS NOT NULL
                    AND LOCATE('[No. SJ:', s.notes) > 0
                    AND TRIM(
                        SUBSTRING_INDEX(
                            SUBSTRING_INDEX(s.notes, '[No. SJ:', -1),
                            ']', 1
                        )
                    ) <> ''
                THEN LEFT(
                    TRIM(
                        SUBSTRING_INDEX(
                            SUBSTRING_INDEX(s.notes, '[No. SJ:', -1),
                            ']', 1
                        )
                    ),
                    100
                ) COLLATE utf8mb4_unicode_ci
                ELSE CONCAT('SJ-LEGACY-', LPAD(s.id, 4, '0')) COLLATE utf8mb4_unicode_ci
            END AS sj_number,
            s.contact_id,
            s.date AS delivery_date,
            NULL AS driver_info,
            s.notes,
            'Terkirim' AS status,
            NOW(),
            NOW()
        FROM sales s
        WHERE s.delivery_status = 'Terkirim Penuh'
            AND NOT EXISTS (
                SELECT 1
                FROM sale_delivery_items sdi
                WHERE sdi.sale_id = s.id
            )
    ");

        DB::statement("
        INSERT INTO sale_delivery_items (
            sale_delivery_id,
            sale_id,
            sale_item_id,
            product_sku,
            quantity,
            hpp_unit,
            warehouse_log,
            created_at,
            updated_at
        )
        SELECT
            sd.id AS sale_delivery_id,
            s.id AS sale_id,
            si.id AS sale_item_id,
            si.product_sku,
            CASE
                WHEN si.delivered_qty > 0
                THEN si.delivered_qty
                ELSE si.quantity
            END AS quantity,
            COALESCE(p.hpp, 0) AS hpp_unit,
            s.notes AS warehouse_log,
            NOW(),
            NOW()
        FROM sales s
        JOIN sale_items si
            ON si.sale_id = s.id
        JOIN sale_deliveries sd
            ON sd.sj_number COLLATE utf8mb4_unicode_ci = (
                CASE
                    WHEN s.notes IS NOT NULL
                        AND LOCATE('[No. SJ:', s.notes) > 0
                        AND TRIM(
                            SUBSTRING_INDEX(
                                SUBSTRING_INDEX(s.notes, '[No. SJ:', -1),
                                ']', 1
                            )
                        ) <> ''
                    THEN LEFT(
                        TRIM(
                            SUBSTRING_INDEX(
                                SUBSTRING_INDEX(s.notes, '[No. SJ:', -1),
                                ']', 1
                            )
                        ),
                        100
                    ) COLLATE utf8mb4_unicode_ci
                    ELSE CONCAT('SJ-LEGACY-', LPAD(s.id, 4, '0')) COLLATE utf8mb4_unicode_ci
                END
            )
        LEFT JOIN products p
            ON p.sku COLLATE utf8mb4_unicode_ci = si.product_sku COLLATE utf8mb4_unicode_ci
        WHERE s.delivery_status = 'Terkirim Penuh'
            AND NOT EXISTS (
                SELECT 1
                FROM sale_delivery_items sdi
                WHERE sdi.sale_item_id = si.id
            )
    ");
    }

    public function down(): void
    {
        /*
         * Sengaja tidak menghapus data hasil migrasi.
         *
         * Migration ini memindahkan/menyalin data historis ke tabel baru.
         * Menghapus data saat rollback berisiko menghapus data Surat Jalan
         * yang sudah digunakan atau diperbarui setelah migration berjalan.
         */
    }
};
