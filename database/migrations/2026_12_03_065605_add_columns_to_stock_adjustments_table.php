
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->string('purpose', 50)
                ->nullable()
                ->after('reason');

            $table->string('status', 30)
                ->default('Approved')
                ->after('purpose');

            $table->string('evidence_photo', 255)
                ->nullable()
                ->after('status');

            $table->timestamp('deleted_at')
                ->nullable()
                ->default(null);
        });
    }

    public function down(): void
    {
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->dropColumn([
                'purpose',
                'status',
                'evidence_photo',
                'deleted_at',
            ]);
        });
    }
};
