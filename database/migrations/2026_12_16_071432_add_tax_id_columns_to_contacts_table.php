
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('tax_id_type', 10)
                ->nullable()
                ->after('type');

            $table->string('tax_id_number', 30)
                ->nullable()
                ->after('tax_id_type');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn([
                'tax_id_type',
                'tax_id_number',
            ]);
        });
    }
};
