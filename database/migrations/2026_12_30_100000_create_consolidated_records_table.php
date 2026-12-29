<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Private history of tourcraft:consolidate-agencies: whose each record was, what it said, and where it is now.
        Schema::create('consolidated_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->index();
            $table->string('source_table', 64);
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('record_id');
            $table->longText('original');
            $table->timestamp('created_at')->nullable();
            $table->unique(['source_table', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consolidated_records');
    }
};
