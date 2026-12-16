
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Workspace Boards
        Schema::create('workspace_boards', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('theme', 40)->default('trello-blue');
            $table->boolean('is_starred')->default(false);

            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index('created_by', 'idx_wb_created_by');
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
        });

        // 2. Workspace Lists
        Schema::create('workspace_lists', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('board_id');
            $table->string('title', 180);
            $table->unsignedInteger('position')->default(0);

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index(
                ['board_id', 'position'],
                'idx_wl_board_pos'
            );

            $table->foreign('board_id', 'fk_wl_board')
                ->references('id')
                ->on('workspace_boards')
                ->cascadeOnDelete();

            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
        });

        // 3. Workspace Cards
        Schema::create('workspace_cards', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('board_id');
            $table->unsignedBigInteger('list_id');

            $table->string('title', 255);
            $table->longText('description')->nullable();

            $table->string('reference_code', 100)->nullable();
            $table->text('labels')->nullable();
            $table->text('assignee_ids')->nullable();

            $table->date('due_date')->nullable();

            $table->boolean('is_completed')->default(false);

            $table->unsignedBigInteger('cover_attachment_id')->nullable();

            $table->unsignedInteger('position')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index(
                ['board_id', 'list_id', 'position'],
                'idx_wc_board_list_pos'
            );

            $table->index('due_date', 'idx_wc_due_date');

            $table->foreign('board_id', 'fk_wc_board')
                ->references('id')
                ->on('workspace_boards')
                ->cascadeOnDelete();

            $table->foreign('list_id', 'fk_wc_list')
                ->references('id')
                ->on('workspace_lists')
                ->cascadeOnDelete();

            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
        });

        // 4. Workspace Attachments
        Schema::create('workspace_attachments', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('card_id');

            $table->string('file_name', 255);
            $table->string('file_path', 500);
            $table->string('disk', 30)->default('s3');

            $table->string('mime_type', 120)->nullable();

            $table->unsignedBigInteger('file_size')->default(0);

            $table->boolean('is_image')->default(false);

            $table->unsignedBigInteger('uploaded_by')->nullable();

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index('card_id', 'idx_wa_card');

            $table->foreign('card_id', 'fk_wa_card')
                ->references('id')
                ->on('workspace_cards')
                ->cascadeOnDelete();

            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
        });

        // 5. Workspace Checklists
        Schema::create('workspace_checklists', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('card_id');

            $table->string('title', 255);
            $table->boolean('is_done')->default(false);

            $table->unsignedInteger('position')->default(0);

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index(
                ['card_id', 'position'],
                'idx_wck_card_pos'
            );

            $table->foreign('card_id', 'fk_wck_card')
                ->references('id')
                ->on('workspace_cards')
                ->cascadeOnDelete();

            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
        });

        // 6. Workspace Comments
        Schema::create('workspace_comments', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('card_id');
            $table->unsignedBigInteger('user_id')->nullable();

            $table->text('body');

            $table->boolean('is_system')->default(false);

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index('card_id', 'idx_wcm_card');

            $table->foreign('card_id', 'fk_wcm_card')
                ->references('id')
                ->on('workspace_cards')
                ->cascadeOnDelete();

            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
        });
    }

    public function down(): void
    {
        // Hapus berdasarkan urutan relasi (child terlebih dahulu)
        Schema::dropIfExists('workspace_comments');
        Schema::dropIfExists('workspace_checklists');
        Schema::dropIfExists('workspace_attachments');
        Schema::dropIfExists('workspace_cards');
        Schema::dropIfExists('workspace_lists');
        Schema::dropIfExists('workspace_boards');
    }
};
