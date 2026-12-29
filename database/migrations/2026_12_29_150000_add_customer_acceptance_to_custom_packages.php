<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_packages', function (Blueprint $table) {
            $table->timestamp('accepted_at')->nullable();
            $table->string('accepted_by')->nullable();
            // The price the customer said yes to: the agency can still change the package afterwards.
            $table->unsignedBigInteger('accepted_total')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('custom_packages', fn (Blueprint $table) => $table->dropColumn(['accepted_at', 'accepted_by', 'accepted_total']));
    }
};
