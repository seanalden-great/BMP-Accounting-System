
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->string('pic_name', 100)
                ->nullable()
                ->after('location');

            $table->timestamp('deleted_at')
                ->nullable()
                ->default(null);
        });
    }

    public function down(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropColumn([
                'pic_name',
                'deleted_at',
            ]);
        });
    }
};
