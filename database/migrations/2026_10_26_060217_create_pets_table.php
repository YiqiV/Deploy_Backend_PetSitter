<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id();

            // Pemilik hewan, terhubung ke tabel users
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name', 40);
            $table->string('type', 20); // Dog, Cat, Bird, Rabbit, Other
            $table->string('breed', 50);
            $table->string('age', 30);   // Contoh: "8 months"
            $table->decimal('weight', 5, 1);
            $table->text('health');
            $table->text('behavior');
            $table->string('photo')->nullable(); // Path foto di storage

            $table->timestamps();
            $table->index(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};