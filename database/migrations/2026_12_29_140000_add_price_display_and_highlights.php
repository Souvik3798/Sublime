<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Links customers already have keep showing totals only, until the agency chooses otherwise.
        Schema::table('custom_packages', fn (Blueprint $table) => $table->string('price_display')->default('total'));
        Schema::table('users', fn (Blueprint $table) => $table->json('highlights')->nullable());
    }

    public function down(): void
    {
        Schema::table('custom_packages', fn (Blueprint $table) => $table->dropColumn('price_display'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('highlights'));
    }
};
