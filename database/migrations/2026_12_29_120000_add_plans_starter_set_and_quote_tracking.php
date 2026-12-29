<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Empty means no end date, so agencies that are already here keep working.
            $table->date('plan_ends_on')->nullable();
            $table->boolean('starter_set')->default(false);
        });
        Schema::table('custom_packages', function (Blueprint $table) {
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('lost_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['plan_ends_on', 'starter_set']));
        Schema::table('custom_packages', fn (Blueprint $table) => $table->dropColumn(['viewed_at', 'lost_at']));
    }
};
