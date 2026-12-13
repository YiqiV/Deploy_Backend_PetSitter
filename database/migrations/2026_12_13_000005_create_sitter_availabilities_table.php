<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitter_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sitter_id')->constrained('users')->cascadeOnDelete();
            $table->date('available_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->boolean('is_available')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['sitter_id', 'available_date', 'start_time', 'end_time'], 'sitter_availability_slot_unique');
            $table->index(['available_date', 'is_available']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitter_availabilities');
    }
};
