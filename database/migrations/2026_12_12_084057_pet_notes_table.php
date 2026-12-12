<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->text('health_notes')->nullable();
            $table->text('care_routine_notes')->nullable();
        });

        // Gabungkan data lama agar tidak hilang.
        DB::statement("
            UPDATE pets
            SET health_notes = NULLIF(CONCAT_WS(CHAR(10),
                NULLIF(TRIM(notes), ''),
                NULLIF(TRIM(special_needs), ''),
                NULLIF(TRIM(medication), ''),
                NULLIF(TRIM(allergies), '')
            ), '')
        ");

        DB::statement("
            UPDATE pets
            SET care_routine_notes = NULLIF(CONCAT_WS(CHAR(10),
                NULLIF(TRIM(personality), ''),
                NULLIF(TRIM(feeding), '')
            ), '')
        ");

        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn([
                'notes',
                'special_needs',
                'medication',
                'allergies',
                'personality',
                'feeding',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->text('notes')->nullable();
            $table->text('special_needs')->nullable();
            $table->text('medication')->nullable();
            $table->text('allergies')->nullable();
            $table->text('personality')->nullable();
            $table->text('feeding')->nullable();
        });

        // Saat rollback, catatan gabungan dikembalikan ke kolom utama.
        DB::statement('UPDATE pets SET notes = health_notes');
        DB::statement('UPDATE pets SET personality = care_routine_notes');

        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn(['health_notes', 'care_routine_notes']);
        });
    }
};