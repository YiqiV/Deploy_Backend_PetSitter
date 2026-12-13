<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('pet_owner');
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('pet_owner')->change();
            });
        }

        DB::table('users')->where('role', 'owner')->update(['role' => 'pet_owner']);
        DB::table('users')->where(function ($query) {
            $query->whereNull('role')->orWhere('role', '');
        })->update(['role' => 'pet_owner']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'role')) {
            DB::table('users')->where('role', 'pet_owner')->update(['role' => 'owner']);
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('owner')->change();
            });
        }
    }
};
