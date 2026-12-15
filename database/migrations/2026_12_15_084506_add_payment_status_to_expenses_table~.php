
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('payment_code', 50)
                ->nullable()
                ->change();

            $table->string('status', 30)
                ->default('Belum Dibayar')
                ->after('payment_code');

            $table->date('paid_at')
                ->nullable()
                ->after('status');
        });

        // Tandai biaya lama yang sudah memiliki payment_code
        // sebagai Lunas.
        DB::table('expenses')
            ->whereNotNull('payment_code')
            ->where('payment_code', '<>', '')
            ->update([
                'status' => 'Lunas',
                'paid_at' => DB::raw('`date`'),
            ]);
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn([
                'status',
                'paid_at',
            ]);

            // Kembalikan payment_code ke VARCHAR(255)
            // jika sebelumnya memang menggunakan ukuran tersebut.
            $table->string('payment_code', 255)
                ->nullable()
                ->change();
        });
    }
};
