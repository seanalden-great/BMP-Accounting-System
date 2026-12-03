
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->integer('min_stock')
                ->default(0)
                ->after('stock');

            $table->string('image', 255)
                ->nullable()
                ->after('min_stock');

            $table->timestamp('deleted_at')
                ->nullable()
                ->default(null);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'min_stock',
                'image',
                'deleted_at',
            ]);
        });
    }
};
    