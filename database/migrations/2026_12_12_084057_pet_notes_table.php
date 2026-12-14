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

        $healthCols = array_values(array_filter(
            ['notes', 'special_needs', 'medication', 'allergies'],
            fn ($col) => Schema::hasColumn('pets', $col)
        ));

        if (!empty($healthCols)) {
            $concatParts = implode(', ', array_map(fn ($col) => "NULLIF(TRIM($col), '')", $healthCols));
            DB::statement("UPDATE pets SET health_notes = NULLIF(CONCAT_WS(CHAR(10), $concatParts), '')");
        }

        $careCols = array_values(array_filter(
            ['personality', 'feeding'],
            fn ($col) => Schema::hasColumn('pets', $col)
        ));

        if (!empty($careCols)) {
            $concatParts = implode(', ', array_map(fn ($col) => "NULLIF(TRIM($col), '')", $careCols));
            DB::statement("UPDATE pets SET care_routine_notes = NULLIF(CONCAT_WS(CHAR(10), $concatParts), '')");
        }

        $colsToDrop = array_merge($healthCols, $careCols);
        if (!empty($colsToDrop)) {
            Schema::table('pets', function (Blueprint $table) use ($colsToDrop) {
                $table->dropColumn($colsToDrop);
            });
        }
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

        if (Schema::hasColumn('pets', 'health_notes')) {
            DB::statement('UPDATE pets SET notes = health_notes');
        }
        if (Schema::hasColumn('pets', 'care_routine_notes')) {
            DB::statement('UPDATE pets SET personality = care_routine_notes');
        }

        $colsToDrop = array_values(array_filter(
            ['health_notes', 'care_routine_notes'],
            fn ($col) => Schema::hasColumn('pets', $col)
        ));

        if (!empty($colsToDrop)) {
            Schema::table('pets', function (Blueprint $table) use ($colsToDrop) {
                $table->dropColumn($colsToDrop);
            });
        }
    }
};