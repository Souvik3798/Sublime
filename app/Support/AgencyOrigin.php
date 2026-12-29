<?php

namespace App\Support;

use App\Models\CustomPackage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Which former agency a record came from, after tourcraft:consolidate-agencies.
class AgencyOrigin
{
    /**
     * The policy points of one quotation. A customer keeps the terms they were quoted: moved packages show their own
     * former agency's points, all others only the points that were not moved in.
     */
    public static function points(string $model, CustomPackage $package): Builder
    {
        $records = DB::table('consolidated_records');
        $agency = (clone $records)->where('source_table', 'custom_packages')->where('source_id', $package->id)->value('agency_id');
        $points = (clone $records)->where('source_table', (new $model)->getTable())->select('record_id');

        return $agency
            ? $model::whereIn('id', $points->where('agency_id', $agency))
            : $model::where('user_id', $package->user_id)->whereNotIn('id', $points->whereColumn('source_id', 'record_id'));
    }

    /** For the lists in the panels, so a moved point is not mistaken for one that new quotations show. */
    public static function note(Model $point): ?string
    {
        $moved = once(fn () => DB::table('consolidated_records')->whereIn('source_table', ['refunds', 'termsandconditions', 'kindlynotes'])
            ->whereColumn('source_id', 'record_id')->get(['source_table', 'source_id'])
            ->mapWithKeys(fn ($row) => ["{$row->source_table}|{$row->source_id}" => true]));

        return $moved->has("{$point->getTable()}|{$point->getKey()}")
            ? 'Shown only on quotations moved from the agency that wrote it. Add it as a new point to use it on new quotations.' : null;
    }
}
