<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->text('explanation')->nullable();
            $table->longText('proof')->nullable();
            $table->string('bank', 60)->nullable();
            $table->string('account_name', 80)->nullable();
            $table->string('account_number', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropColumn(['explanation', 'proof', 'bank', 'account_name', 'account_number']);
        });
    }
};
