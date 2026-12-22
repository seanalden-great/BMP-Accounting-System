
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Workspace Lists
        Schema::table('workspace_lists', function (Blueprint $table) {
            $table->boolean('is_pinned')
                ->default(false)
                ->after('position');

            $table->boolean('is_archived')
                ->default(false)
                ->after('is_pinned');

            $table->json('watcher_ids')
                ->nullable()
                ->after('is_archived');

            $table->json('automation_rules')
                ->nullable()
                ->after('watcher_ids');

            $table->index(
                ['board_id', 'is_archived', 'is_pinned'],
                'idx_workspace_lists_pin_arch'
            );
        });

        // Workspace Cards
        Schema::table('workspace_cards', function (Blueprint $table) {
            $table->boolean('is_archived')
                ->default(false)
                ->after('position');

            $table->index(
                ['list_id', 'is_archived'],
                'idx_workspace_cards_archived'
            );
        });
    }

    public function down(): void
    {
        // Rollback Workspace Cards
        Schema::table('workspace_cards', function (Blueprint $table) {
            $table->dropIndex('idx_workspace_cards_archived');

            $table->dropColumn('is_archived');
        });

        // Rollback Workspace Lists
        Schema::table('workspace_lists', function (Blueprint $table) {
            $table->dropIndex('idx_workspace_lists_pin_arch');

            $table->dropColumn([
                'is_pinned',
                'is_archived',
                'watcher_ids',
                'automation_rules',
            ]);
        });
    }
};
