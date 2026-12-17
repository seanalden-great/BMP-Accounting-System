
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update workspace_attachments
        Schema::table('workspace_attachments', function (Blueprint $table) {
            // $table->string('attachment_type', 20)
            //     ->default('file')
            //     ->after('card_id');

            $table->string('file_path', 2048);
        });

        // 2. Create workspace_presences
        Schema::create('workspace_presences', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('board_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('active_card_id')->nullable();

            $table->timestamp('last_seen_at')
                ->useCurrent();

            $table->unique(
                ['board_id', 'user_id'],
                'uq_wp_board_user'
            );

            $table->index(
                ['board_id', 'last_seen_at'],
                'idx_wp_board_seen'
            );

            $table->foreign('board_id', 'fk_wp_board')
                ->references('id')
                ->on('workspace_boards')
                ->cascadeOnDelete();
        });

        // 3. Create workspace_activities
        Schema::create('workspace_activities', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('board_id');
            $table->unsignedBigInteger('list_id')->nullable();
            $table->unsignedBigInteger('card_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();

            $table->string('action', 50);
            $table->string('target_type', 30);
            $table->string('target_title', 255)->nullable();
            $table->string('summary', 500);

            $table->longText('changes')->nullable();

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index(
                ['board_id', 'created_at'],
                'idx_wact_board_created'
            );

            $table->foreign('board_id', 'fk_wact_board')
                ->references('id')
                ->on('workspace_boards')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Rollback workspace_activities
        Schema::dropIfExists('workspace_activities');

        // Rollback workspace_presences
        Schema::dropIfExists('workspace_presences');

        // Rollback workspace_attachments
        Schema::table('workspace_attachments', function (Blueprint $table) {
            $table->dropColumn('attachment_type');

            $table->string('file_path', 255)->change();
        });
    }
};
