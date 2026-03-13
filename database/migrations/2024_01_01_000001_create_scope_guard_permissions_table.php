<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scope_guard_permissions', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('scope', 100)->index();
            $table->string('action', 100)->index();

            $table->string('entity_type', 255)->index();
            // entity_id is a string to support any user model ID type (int, UUID, ULID, etc.)
            $table->string('entity_id', 100)->index();

            $table->enum('type', ['allow', 'deny'])->default('allow');

            $table->integer('priority')->default(0);

            $table->json('dimensions')->default('{}');

            $table->boolean('is_wildcard')->default(false);

            $table->boolean('include_children')->default(true);

            $table->boolean('disabled')->default(false);

            // Audit fields reference user model ID (can be int, UUID, ULID, etc.)
            $table->string('created_by', 100)->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->string('deleted_by', 100)->nullable();

            $table->timestamps();
            $table->timestamp('deleted_at')->nullable();

            // Single-column indexes
            $table->index(['entity_type', 'entity_id']);
            $table->index('type');
            $table->index('priority');
            $table->index('is_wildcard');
            $table->index('include_children');
            $table->index('disabled');

            // Composite indexes for common queries
            $table->index(['entity_type', 'entity_id', 'scope', 'action']);
            $table->index(['scope', 'action', 'type']);
            $table->index(['entity_type', 'deleted_at']);
            $table->index(['disabled', 'scope', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scope_guard_permissions');
    }
};
