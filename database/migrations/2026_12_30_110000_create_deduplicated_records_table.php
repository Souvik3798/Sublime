<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Private history of tourcraft:consolidate-agencies --deduplicate-admin: every record it changed or removed.
        Schema::create('deduplicated_records', function (Blueprint $table) {
            $table->id();
            $table->string('source_table', 64);
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('record_id');
            $table->unsignedBigInteger('agency_id')->nullable();
            $table->longText('original');
            $table->longText('discarded')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['source_table', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deduplicated_records');
    }
};
