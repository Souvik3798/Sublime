<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['destinations', 'hotel_categories', 'hotels'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('name_key')->nullable();
                $table->timestamp('approved_at')->nullable();
                // Shared records stay when the agency that added them is deleted.
                $table->dropForeign(['user_id']);
                $table->unsignedBigInteger('user_id')->nullable()->change();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete()->cascadeOnUpdate();
            });
        }
        // Deleting a destination or type must never delete hotels, and every agency's prices with them.
        Schema::table('hotels', function (Blueprint $table) {
            $table->dropForeign(['destination_id']);
            $table->dropForeign(['hotel_category_id']);
            $table->foreign('destination_id')->references('id')->on('destinations')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('hotel_category_id')->references('id')->on('hotel_categories')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        foreach (['destinations', 'hotel_categories', 'hotels'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['name_key', 'approved_at']));
        }
    }
};
