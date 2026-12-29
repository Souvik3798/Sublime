<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Set for staff: the agency account whose records they work on.
        Schema::table('users', fn (Blueprint $table) => $table->foreignId('agency_id')->nullable()->constrained('users')->cascadeOnDelete());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('agency_id'));
    }
};
