<?php

namespace App\Console\Commands\Concerns;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * One record per room type, cab, ferry, entry fee and itinerary in Admin's own lists.
 * Rates that only one record has are all kept; where they differ, the most recently saved one stays.
 */
trait DeduplicatesAdmin
{
    // What makes two records the same thing. The itinerary's short description keeps differently worded days apart.
    private const SAME = [
        'room_categories' => ['hotel_id', 'category'],
        'cabs' => ['Title'],
        'ferries' => ['Title'],
        'entryfees' => ['place'],
        'iternity_templates' => ['Title', 'Description'],
    ];

    // Chosen by the owner, where the newest record is not the one to keep.
    private const KEEP = ['iternity_templates' => [103]];

    // The same property entered twice under two names, confirmed by the owner: removed => kept.
    private const SAME_HOTEL = [91 => 43];

    private const ROOM_RATES = ['cp', 'ap', 'map', 'cp_seasonal', 'ap_seasonal', 'map_seasonal'];

    /** table => ids that may differ from before */
    private array $touched = [];

    private function deduplicate(): int
    {
        if (! Schema::hasTable('deduplicated_records')) {
            throw new RuntimeException('Run "php artisan migrate --force" first.');
        }
        // Nothing here is about other accounts.
        $this->agencies = collect();
        foreach (['packages' => 'custom_packages', 'customers' => 'customers'] as $option => $table) {
            $count = DB::table($table)->where('user_id', $this->admin)->count();
            $this->line("Admin has {$count} {$option}.");
            if (filled($this->option($option)) && (int) $this->option($option) !== $count) {
                throw new RuntimeException("Expected {$this->option($option)} {$option}, but there are {$count}. Leave out --{$option} if you added or removed some yourself.");
            }
        }

        return $this->perform('Merge the duplicates in Admin\'s lists?', function (string $folder) {
            $before = $this->picture();
            $this->mergeSameHotels();
            foreach (self::SAME as $table => $keys) {
                $this->mergeSameRecords($table, $keys);
            }
            if (! $this->merged) {
                $this->info('Nothing to do: there are no duplicates left.');

                return false;
            }
            $this->remapPackages();
            foreach ($this->merged as $table => $ids) {
                foreach ($ids as $from => $to) {
                    DB::table('consolidated_records')->where('source_table', $table)->where('record_id', $from)->update(['record_id' => $to]);
                }
            }
            // Hotels last: deleting one would also delete the albums and rooms still linked to it.
            foreach ([...array_diff(array_keys($this->merged), ['hotels']), ...(isset($this->merged['hotels']) ? ['hotels'] : [])] as $table) {
                DB::table($table)->whereIn('id', array_keys($this->merged[$table]))->delete();
            }
            $after = $this->picture();
            $this->check($before, $after);
            $this->saveReport($folder, $before['counts'], $after['counts']);
        }, 'Done. The duplicates are merged.');
    }

    private function mergeSameHotels(): void
    {
        foreach (self::SAME_HOTEL as $from => $to) {
            $hotels = DB::table('hotels')->whereIn('id', [$from, $to])->where('user_id', $this->admin)->get()->keyBy('id');
            if ($hotels->count() < 2) {
                continue;
            }
            $albums = DB::table('hotel_images')->whereIn('hotel_id', [$from, $to])->get()->groupBy('hotel_id');
            $photos = fn (int $hotel) => $albums->get($hotel, collect())->flatMap(fn ($album) => $this->photos($album))
                ->map(fn ($path) => $this->fingerprint($path))->unique()->sort()->values()->all();
            $kept = $albums->get($to)?->first();
            if (! $kept || $photos($from) !== $photos($to) || $hotels[$from]->destination_id !== $hotels[$to]->destination_id
                || DB::table('room_categories')->where('hotel_id', $from)->exists()
                || $albums->flatten()->contains(fn ($album) => $album->user_id !== $this->admin)) {
                $this->warnings[] = "Hotels #{$from} and #{$to} were not merged: they no longer have the same photos and place, or #{$from} has rooms now.";
                continue;
            }
            foreach ($albums->get($from) as $album) {
                $this->drop('hotel_images', $album, $kept->id, $hotels[$from]->hotelName, ['images' => $album->images]);
            }
            $this->drop('hotels', $hotels[$from], $to, $hotels[$from]->hotelName, ['hotelName' => $hotels[$from]->hotelName]);
        }
    }

    private function mergeSameRecords(string $table, array $keys): void
    {
        $groups = DB::table($table)->where('user_id', $this->admin)->orderBy('id')->get()
            ->groupBy(fn ($row) => implode('|', array_map(fn ($key) => $this->name((string) $row->$key), $keys)));

        foreach ($groups->filter(fn ($same) => $same->count() > 1) as $same) {
            // Newest first; when that is not known, the one with the most rates.
            $same = $same->sort(fn ($a, $b) => [$b->updated_at, count($this->rates($table, $b)), $b->id] <=> [$a->updated_at, count($this->rates($table, $a)), $a->id])->values();
            // The oldest record stays, with the newest rates in it: quotations list their items in this order.
            $keep = $same->first(fn ($row) => in_array($row->id, self::KEEP[$table] ?? [], true)) ?? $same->sortBy('id')->first();
            $name = trim($keep->{$keys[1] ?? $keys[0]} ?? '');
            if ($table === 'iternity_templates') {
                $name = trim($keep->Title);
                foreach ($same->where('id', '!=', $keep->id) as $row) {
                    $this->drop($table, $row, $keep->id, $name, array_filter(['Longdescription' => $row->Longdescription, 'locationCovered' => $row->locationCovered],
                        fn ($value, $field) => $value !== $keep->$field, ARRAY_FILTER_USE_BOTH));
                }
                continue;
            }

            [$rates, $from] = $this->bestRates($table, $same);
            foreach ($same->where('id', '!=', $keep->id) as $row) {
                $this->drop($table, $row, $keep->id, $name, array_filter($this->rates($table, $row), fn ($value, $slot) => ! $this->sameRate($value, $rates[$slot]), ARRAY_FILTER_USE_BOTH));
            }
            $changes = $this->columns($table, $keep, $rates);
            if ($changes) {
                $old = array_filter($this->rates($table, $keep), fn ($value, $slot) => ! $this->sameRate($value, $rates[$slot]), ARRAY_FILTER_USE_BOTH);
                $this->remember($table, $keep, $keep->id, $old);
                DB::table($table)->where('id', $keep->id)->update($changes + ['updated_at' => $same->first()->updated_at]);
                $this->line("  {$table} #{$keep->id} updated  {$name}" . ($old ? ' | ' . collect($old)
                    ->map(fn ($value, $slot) => "{$slot} " . $this->show($value) . ' → ' . $this->show($rates[$slot]))->join(', ') : ''));
                $this->touched[$table][] = $keep->id;
            }
            $older = array_filter($from, fn ($id) => $id !== $same->first()->id);
            foreach (collect($older)->groupBy(fn ($id) => $id, true) as $id => $slots) {
                $this->warnings[] = "{$name} (#{$keep->id}): " . $slots->keys()->map(fn ($slot) => "{$slot} " . $this->show($rates[$slot]))->join(', ')
                    . ' come from an older price list (' . substr((string) $same->firstWhere('id', $id)->updated_at, 0, 10) . '). Please check them.';
            }
        }
    }

    /** @return array{array, array} slot => value, slot => id of the record it came from */
    private function bestRates(string $table, Collection $same): array
    {
        $rates = $from = [];
        // Prices given twice in one record contradict each other, so another record's clear price goes first.
        foreach ([true, false] as $clear) {
            foreach ($same as $row) {
                foreach ($this->rates($table, $row) as $slot => $value) {
                    if (! isset($rates[$slot]) && (count(array_unique($value)) === 1 || ! $clear)) {
                        [$rates[$slot], $from[$slot]] = [$value, $row->id];
                    }
                }
            }
        }

        return [$rates, $from];
    }

    /** Every rate a record really has: slot => prices. Empty and zero are no rate. */
    private function rates(string $table, object $row): array
    {
        $rates = [];
        if ($table === 'room_categories') {
            foreach (self::ROOM_RATES as $field) {
                $rates[$field][] = $row->$field;
            }
        } elseif ($table === 'entryfees') {
            $rates['fee'][] = $row->fee;
        } elseif ($table !== 'iternity_templates') {
            foreach ($this->items($row->price) as $item) {
                $rates[$table === 'cabs' ? "{$item['vehicle_type']}-seater" : "{$item['location']} {$item['class']}"][] = $item['price'];
            }
        }

        return array_filter(array_map(fn ($prices) => array_values(array_filter($prices, fn ($price) => is_numeric($price) && $price > 0)), $rates));
    }

    private function columns(string $table, object $keep, array $rates): array
    {
        $current = $this->rates($table, $keep);
        $different = array_filter($rates, fn ($value, $slot) => ! isset($current[$slot]) || ! $this->sameRate($value, $current[$slot]), ARRAY_FILTER_USE_BOTH);
        if (! $different) {
            return [];
        }
        if ($table === 'room_categories' || $table === 'entryfees') {
            return array_map(fn ($value) => $value[0], $different);
        }

        $items = [];
        foreach ($rates as $slot => $prices) {
            foreach ($prices as $price) {
                $items[] = $table === 'cabs' ? ['vehicle_type' => substr($slot, 0, -7), 'price' => $price]
                    : ['location' => strtok($slot, ' '), 'class' => substr($slot, strpos($slot, ' ') + 1), 'price' => $price];
            }
        }
        $routes = array_flip(array_values(array_unique(array_column($items, 'location'))));
        usort($items, fn ($a, $b) => $table === 'cabs' ? (int) $a['vehicle_type'] <=> (int) $b['vehicle_type'] : $routes[$a['location']] <=> $routes[$b['location']]);

        return ['price' => json_encode($items)];
    }

    private function sameRate(array $one, array $two): bool
    {
        return array_map(floatval(...), $one) === array_map(floatval(...), $two);
    }

    private function show(mixed $value): string
    {
        return is_array($value) ? '₹' . implode(' and ₹', $value) : (string) $value;
    }

    private function drop(string $table, object $row, int $to, string $name, array $discarded): void
    {
        $this->merged[$table][$row->id] = $to;
        $this->touched[$table][] = $row->id;
        $this->remember($table, $row, $to, $discarded);
        $this->line("  {$table} #{$row->id} → #{$to}  {$name}" . (! $discarded ? '' : ' | archived: '
            . collect($discarded)->map(fn ($value, $slot) => is_array($value) ? "{$slot} " . $this->show($value) : $slot)->join(', ')));
    }

    private function remember(string $table, object $row, int $to, array $discarded): void
    {
        $agency = DB::table('consolidated_records')->where('source_table', $table)->where('source_id', $row->id)->value('agency_id');
        DB::table('deduplicated_records')->insert(['source_table' => $table, 'source_id' => $row->id, 'record_id' => $to, 'agency_id' => $agency,
            'original' => json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'discarded' => $discarded ? json_encode($discarded, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null, 'created_at' => now()]);
        foreach ($discarded as $slot => $value) {
            $this->conflicts[] = [$table, $row->id, $agency ?? $this->admin, $row->Title ?? $row->category ?? $row->place ?? $row->hotelName ?? "album of hotel {$row->hotel_id}",
                "{$slot}: " . $this->show($value), $to, $this->admin, '', 'Archived'];
        }
    }
}
