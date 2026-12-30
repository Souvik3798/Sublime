<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Empty on a package means the agency's own choice, empty on an agency means the first design.
        Schema::table('users', fn (Blueprint $table) => $table->string('design')->nullable());
        Schema::table('custom_packages', fn (Blueprint $table) => $table->string('design')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('design'));
        Schema::table('custom_packages', fn (Blueprint $table) => $table->dropColumn('design'));
    }
};
