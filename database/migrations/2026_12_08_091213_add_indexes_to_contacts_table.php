<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            // 1. Composite index pada type dan name
            $table->index(
                ['type', 'name'],
                'idx_contacts_type_name'
            );

            // 2. Index pada name
            $table->index(
                'name',
                'idx_contacts_name'
            );
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropIndex('idx_contacts_type_name');
            $table->dropIndex('idx_contacts_name');
        });
    }
};
