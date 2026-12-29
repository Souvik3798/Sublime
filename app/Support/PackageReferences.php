<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

// Packages keep hotels and destinations inside JSON columns, which the database cannot link or update by itself.
class PackageReferences
{
    public static function has(string $column, string $field, int|string $value): bool
    {
        foreach (DB::table('custom_packages')->whereNotNull($column)->pluck($column) as $json) {
            if (in_array((string) $value, array_map('strval', array_column(json_decode($json, true) ?: [], $field)), true)) {
                return true;
            }
        }

        return false;
    }

    public static function replace(string $column, string $field, int|string $from, int|string $to): void
    {
        foreach (DB::table('custom_packages')->whereNotNull($column)->select('id', $column)->lazyById() as $package) {
            $items = json_decode($package->$column, true) ?: [];
            $changed = false;
            foreach ($items as $key => $item) {
                if (isset($item[$field]) && (string) $item[$field] === (string) $from) {
                    $items[$key][$field] = (string) $to;
                    $changed = true;
                }
            }
            if ($changed) {
                DB::table('custom_packages')->where('id', $package->id)->update([$column => json_encode($items)]);
            }
        }
    }
}
