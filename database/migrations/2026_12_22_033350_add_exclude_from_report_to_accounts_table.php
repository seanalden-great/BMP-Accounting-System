
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('exclude_from_report')
                ->default(false)
                ->after('level');

            $table->index(
                'exclude_from_report',
                'idx_accounts_exclude_report'
            );
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropIndex('idx_accounts_exclude_report');

            $table->dropColumn('exclude_from_report');
        });
    }
};
