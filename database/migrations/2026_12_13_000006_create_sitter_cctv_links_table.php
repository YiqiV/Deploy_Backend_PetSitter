<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitter_cctv_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sitter_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 100)->nullable();
            $table->text('url');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['sitter_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitter_cctv_links');
    }
};
