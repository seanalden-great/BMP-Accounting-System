
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->bigIncrements('id');

            $table->string('idempotency_key', 100);

            $table->unsignedBigInteger('user_id')
                ->default(0);

            $table->string('method', 10);

            $table->string('path', 255);

            $table->char('request_hash', 64);

            $table->enum('status', [
                'processing',
                'completed',
            ])->default('processing');

            $table->unsignedSmallInteger('response_status')
                ->nullable();

            $table->longText('response_body')
                ->nullable();

            $table->timestamp('created_at')
                ->nullable()
                ->useCurrent();

            $table->timestamp('expires_at')
                ->nullable();

            // Primary Key
            // Sudah dibuat melalui bigIncrements()

            // Unique Index
            $table->unique(
                ['idempotency_key', 'user_id'],
                'uq_idempotency_key_user'
            );

            // Index
            $table->index(
                'expires_at',
                'idx_idempotency_expires_at'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
