<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_documents', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('title');
            $table->string('folder_id')->nullable();
            $table->string('project_id')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_documents');
    }
};
