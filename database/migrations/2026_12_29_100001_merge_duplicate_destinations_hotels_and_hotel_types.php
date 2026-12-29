<?php

use App\Models\destination;
use App\Models\Hotel;
use App\Models\HotelCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            // Everything already in use is approved; the keys are needed before the first merge.
            foreach ([destination::class, HotelCategory::class, Hotel::class] as $model) {
                foreach (DB::table((new $model)->getTable())->get() as $row) {
                    DB::table((new $model)->getTable())->where('id', $row->id)
                        ->update(['name_key' => $model::nameKey($row->{$model::NAME}), 'approved_at' => now()]);
                }
            }
            // Destinations first: that brings hotels with the same name together. The oldest record is kept.
            foreach ([destination::class, HotelCategory::class, Hotel::class] as $model) {
                $groups = $model::orderBy('id')->get()->groupBy(fn ($row) => implode('|', $row->only(['name_key', ...$model::WITHIN])));
                foreach ($groups as $group) {
                    $keep = $group->shift();
                    // Merging destinations can already have removed some hotels.
                    $group->each(fn ($duplicate) => $duplicate->mergeInto($keep));
                }
            }
        });

        Schema::table('destinations', fn (Blueprint $table) => $table->unique('name_key'));
        Schema::table('hotel_categories', fn (Blueprint $table) => $table->unique('name_key'));
        Schema::table('hotels', fn (Blueprint $table) => $table->unique(['name_key', 'destination_id']));
    }

    // Merged records cannot be split again; restore the backup instead.
    public function down(): void
    {
        Schema::table('destinations', fn (Blueprint $table) => $table->dropUnique(['name_key']));
        Schema::table('hotel_categories', fn (Blueprint $table) => $table->dropUnique(['name_key']));
        Schema::table('hotels', function (Blueprint $table) {
            $table->index('destination_id');
            $table->dropUnique(['name_key', 'destination_id']);
        });
    }
};
