<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type');
            $table->string('breed')->nullable();
            $table->string('age')->nullable();
            $table->string('photo')->nullable();
            $table->string('weight')->nullable();
            $table->string('personality')->nullable();
            $table->string('special_needs')->nullable();
            $table->text('notes')->nullable();
            $table->text('feeding')->nullable();
            $table->text('medication')->nullable();
            $table->text('allergies')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pets');
    }
};
