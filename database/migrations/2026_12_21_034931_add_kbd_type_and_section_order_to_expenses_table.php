
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('kbd_type', 30)
                ->default('regular')
                ->after('kbd_no');

            $table->string('reimbursement_title', 150)
                ->nullable()
                ->after('kbd_type');

            $table->unsignedInteger('section_order')
                ->default(0)
                ->after('reimbursement_title');

            $table->index(
                ['kbd_no', 'section_order'],
                'idx_expenses_kbd_section'
            );
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('idx_expenses_kbd_section');

            $table->dropColumn([
                'kbd_type',
                'reimbursement_title',
                'section_order',
            ]);
        });
    }
};
