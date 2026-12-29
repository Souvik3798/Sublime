<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\DeduplicatesAdmin;
use App\Support\PackagePrice;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Moves everything the former agencies own to the Admin account, then removes their logins.
 * A dry run does the same work and the same checks inside a transaction, and then undoes it.
 */
class ConsolidateAgencies extends Command
{
    use DeduplicatesAdmin;

    protected $signature = 'tourcraft:consolidate-agencies
        {--admin=admin@gmail.com : Email of the account that keeps everything}
        {--agencies= : IDs of the former agencies, for example 3,4,5. Needed with --apply}
        {--apply : Really make the changes}
        {--backup : Only make a backup of the database and the uploaded files}
        {--deduplicate-admin : Merge the duplicate prices in Admin\'s own lists instead}
        {--packages= : With --deduplicate-admin, stop unless Admin has this many packages}
        {--customers= : With --deduplicate-admin, stop unless Admin has this many customers}
        {--verify : Only check the result of an earlier --apply}
        {--allow-missing-images : Continue although some photo files are already missing}';

    protected $description = 'Move all former agencies\' data to Admin (dry run unless --apply is given)';

    // Lists where the same thing may be saved by several agencies => what makes two of them the same thing.
    private const CATALOGUE = [
        'categories' => ['name'],
        'cabs' => ['Title'],
        'ferries' => ['Title'],
        'entryfees' => ['place'],
        'addons' => ['name'],
        'water_sports_activities' => ['name'],
        'room_categories' => ['hotel_id', 'category'],
        'iternity_templates' => ['Title'],
        'package_templates' => ['name', 'days', 'nights', 'category_id'],
        'refunds' => ['point'],
        'termsandconditions' => ['point'],
        'kindlynotes' => ['point'],
    ];

    // Names exist only once in these already, and bookings are never merged: only the owner changes.
    private const MOVE_ONLY = ['destinations', 'hotel_categories', 'hotels', 'general_packages', 'website_updates', 'custom_packages', 'payments'];

    // Not agency data: old safety copy, and logins that are removed separately.
    private const IGNORED = ['customers_backup_2026_12', 'sessions'];

    // Records packages point to inside JSON: column, field in each item (null: the item is the id), table, its name.
    private const REFERENCES = [
        ['rooms', 'location', 'destinations', 'Title'],
        ['rooms', 'hotel_type', 'hotel_categories', 'category'],
        ['rooms', 'hotel_name', 'hotels', 'hotelName'],
        ['rooms', 'room_type', 'room_categories', 'category'],
        ['cruz', 'cruz', 'ferries', 'Title'],
        ['addons', 'addon', 'addons', 'name'],
        ['vehicle', null, 'cabs', 'Title'],
        ['place', null, 'entryfees', 'place'],
    ];

    private int $admin;

    private Collection $agencies;

    private array $conflicts = [];

    private array $warnings = [];

    /** table => [removed id => kept id] */
    private array $merged = [];

    public function handle(): int
    {
        // Every package and its history is held in memory to compare it.
        ini_set('memory_limit', '512M');

        try {
            if (! Schema::hasTable('consolidated_records')) {
                throw new RuntimeException('Run "php artisan migrate --force" first.');
            }
            $this->findAccounts();
            if ($this->option('verify')) {
                return $this->verifyEarlierRun();
            }
            if ($this->option('backup')) {
                $this->backUp($this->folder());

                return self::SUCCESS;
            }
            if ($this->option('deduplicate-admin')) {
                return $this->deduplicate();
            }
            if ($this->agencies->isEmpty()) {
                $this->info('Nothing to do: there are no former agencies left to move.');

                return self::SUCCESS;
            }

            return $this->consolidate();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            $this->line('Nothing was changed.');

            return self::FAILURE;
        }
    }

    private function findAccounts(): void
    {
        $admin = DB::table('users')->where('email', $this->option('admin'))->first();
        if (! $admin || ! $admin->is_admin || $admin->agency_id) {
            throw new RuntimeException("No admin account with the email {$this->option('admin')} was found.");
        }
        $this->admin = $admin->id;

        $this->agencies = DB::table('users')->where('id', '!=', $admin->id)->whereNull('agency_id')->orderBy('id')->get()->keyBy('id');
        if (blank($this->option('agencies'))) {
            if ($this->option('apply') && ! $this->option('deduplicate-admin') && $this->agencies->isNotEmpty()) {
                throw new RuntimeException('Say which agencies to move, so a new one is never included by accident: --agencies=' . $this->agencies->keys()->join(','));
            }

            return;
        }

        $ids = array_map('trim', explode(',', $this->option('agencies')));
        $done = DB::table('consolidated_records')->where('source_table', 'users')->pluck('source_id')->map(strval(...));
        foreach ($ids as $id) {
            if (! ctype_digit($id) || (! $this->agencies->has((int) $id) && ! $done->contains($id))) {
                throw new RuntimeException("\"{$id}\" is not the ID of an agency account.");
            }
        }
        $this->agencies = $this->agencies->only(array_map('intval', $ids));
    }

    private function consolidate(): int
    {
        foreach ($this->agencies as $agency) {
            $this->line("Remove: #{$agency->id} {$agency->name}" . ($agency->is_admin ? ' (also has admin rights)' : ''));
        }

        return $this->perform("Move everything to Admin and remove these {$this->agencies->count()} logins?", function (string $folder) {
            $before = $this->picture();
            $this->archive();
            $this->moveCatalogue();
            $this->movePhotos();
            $this->moveCustomers();
            foreach (self::MOVE_ONLY as $table) {
                $this->owned($table)->update(['user_id' => $this->admin]);
            }
            $this->remapPackages();
            foreach ($this->merged as $table => $ids) {
                DB::table($table)->whereIn('id', array_keys($ids))->delete();
            }
            $this->line('Comparing with before...');
            $after = $this->picture();
            $this->check($before, $after);
            $this->removeAccounts($after);
            $this->saveReport($folder, $before['counts'], $after['counts']);
        }, 'Done. Everything belongs to Admin now and the agency logins are removed.');
    }

    /** Checks, asks, backs up, and does $work in one transaction that a dry run undoes. */
    private function perform(string $question, Closure $work, string $done): int
    {
        $this->merged = $this->touched = $this->conflicts = $this->warnings = [];
        $apply = $this->option('apply');
        $this->line($apply ? '<comment>APPLY: changes will be saved.</comment>' : '<comment>DRY RUN: every change is undone at the end.</comment>');
        $this->line('Keep:   #' . $this->admin . ' ' . $this->option('admin'));
        $this->line('Checking the database and the photos...');
        $this->checkBeforeStart();
        $folder = $this->folder($apply ? '' : '-dry-run');
        if ($apply) {
            if (! app()->isDownForMaintenance()) {
                throw new RuntimeException('Close the site first, so nobody saves anything in between: php artisan down');
            }
            if (! $this->confirm($question)) {
                throw new RuntimeException('Stopped.');
            }
            $this->backUp($folder);
        }

        $this->line('Working...');
        DB::beginTransaction();
        try {
            // Nobody can add a record to any account until this is finished.
            DB::table('users')->lockForUpdate()->get();
            $changed = $work($folder) !== false;
            $apply ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e instanceof RuntimeException ? $e : new RuntimeException($e->getMessage(), 0, $e);
        }
        $changed && $this->info($apply ? $done : 'Dry run finished: all checks passed and nothing was changed.');

        return self::SUCCESS;
    }

    private function checkBeforeStart(): void
    {
        $problems = [];
        if (DB::getDriverName() !== 'sqlite') {
            foreach (Schema::getTables() as $table) {
                if ($table['schema'] === DB::getDatabaseName() && strcasecmp((string) $table['engine'], 'InnoDB') !== 0) {
                    $problems[] = "Table {$table['name']} cannot undo changes (it is not InnoDB).";
                }
            }
        }
        $known = [...array_keys(self::CATALOGUE), ...self::MOVE_ONLY, 'hotel_images', 'customers'];
        foreach ($this->ownedTables() as $table) {
            if (! in_array($table, $known, true) && $this->owned($table)->exists()) {
                $problems[] = "Table {$table} holds agency data this command does not know.";
            }
        }
        foreach (DB::table('users')->whereIn('agency_id', $this->agencies->keys())->get() as $staff) {
            $problems[] = "Staff login #{$staff->id} {$staff->email} belongs to agency #{$staff->agency_id}. Remove it first if it is no longer needed.";
        }
        array_push($problems, ...$this->brokenLinks());
        $missing = $this->missingImages();
        foreach ($missing as $path) {
            $this->warnings[] = "Photo file is already missing: {$path}";
        }
        if ($missing && ! $this->option('allow-missing-images')) {
            $problems[] = count($missing) . ' photo files are missing, for example ' . $missing[0] . '. Restore them, or add --allow-missing-images to continue without them.';
        }
        if ($problems) {
            throw new RuntimeException("Stopped before starting:\n- " . implode("\n- ", $problems));
        }

        $admin = DB::table('users')->find($this->admin);
        $empty = array_filter(['logo', 'phone', 'address'], fn ($field) => blank($admin->$field));
        $this->warnings[] = "Customers will see \"{$admin->name}\" and {$admin->email} on all moved quotations and vouchers"
            . ($empty ? ', without a ' . implode(', ', $empty) : '') . '. Quote-accepted emails go there too.';
        if ($jobs = DB::table('jobs')->count()) {
            $this->warnings[] = "{$jobs} emails are still waiting to be sent; those to removed agencies will not go out.";
        }
    }

    // ---- Moving ----

    /** @return \Illuminate\Database\Query\Builder rows that still belong to a former agency */
    private function owned(string $table): \Illuminate\Database\Query\Builder
    {
        return DB::table($table)->whereIn('user_id', $this->agencies->keys());
    }

    private function archive(): void
    {
        $save = fn (string $table, Collection $rows, string $owner) => $rows->chunk(100)->each(fn ($chunk) => DB::table('consolidated_records')->insert(
            $chunk->map(fn ($row) => ['agency_id' => $row->$owner, 'source_table' => $table, 'source_id' => $row->id, 'record_id' => $row->id,
                'original' => json_encode(Arr::except((array) $row, ['password', 'remember_token']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'created_at' => now()])->values()->all()
        ));
        foreach ([...array_keys(self::CATALOGUE), ...self::MOVE_ONLY, 'hotel_images', 'customers'] as $table) {
            $save($table, $this->owned($table)->orderBy('id')->get(), 'user_id');
        }
        $save('users', $this->agencies->values(), 'id');
    }

    private function moveCatalogue(): void
    {
        foreach (self::CATALOGUE as $table => $keys) {
            $name = fn ($row) => implode('|', array_map(fn ($key) => $table === 'refunds' || $table === 'termsandconditions' || $table === 'kindlynotes'
                ? $this->text($row->$key) : $this->name((string) $row->$key), $keys));
            $kept = DB::table($table)->where('user_id', $this->admin)->orderBy('id')->get()->groupBy($name);

            foreach ($this->owned($table)->orderBy('id')->get() as $row) {
                $same = $kept->get($name($row), collect());
                $values = $this->values($row, $keys);
                $target = $same->first(fn ($other) => $this->values($other, $keys) === $values);
                if (! $target) {
                    // Admin's value wins. Between two agencies nobody has decided, so both stay.
                    $target = $same->firstWhere('user_id', $this->admin);
                    foreach ($target ? [$target] : $same as $other) {
                        $this->conflict($table, $row, $other, $keys, $target ? 'Admin value kept' : 'Both kept');
                    }
                }
                if ($target) {
                    $this->merge($table, $row->id, $target->id);
                } else {
                    DB::table($table)->where('id', $row->id)->update(['user_id' => $this->admin]);
                    $kept->put($name($row), $same->push($row));
                }
            }
            // Later lists are compared by category, so these links move at once.
            foreach ($table === 'categories' ? ['custom_packages', 'package_templates', 'general_packages'] : [] as $user) {
                foreach ($this->merged[$table] ?? [] as $from => $to) {
                    DB::table($user)->where('category_id', $from)->update(['category_id' => $to]);
                }
            }
        }
    }

    // One set of photos per hotel, with every different photo in it. Files are never touched.
    private function movePhotos(): void
    {
        $sets = DB::table('hotel_images')->whereIn('user_id', [$this->admin, ...$this->agencies->keys()])
            ->orderByRaw('user_id = ? desc', [$this->admin])->orderBy('id')->get();
        foreach ($sets->groupBy('hotel_id') as $same) {
            $keep = $same->first();
            if ($same->every(fn ($set) => $set->user_id === $this->admin)) {
                continue;
            }
            $photos = $same->flatMap(fn ($set) => $this->photos($set))->unique(fn ($path) => $this->fingerprint($path))->values()->all();
            DB::table('hotel_images')->where('id', $keep->id)->update(['user_id' => $this->admin]
                + ($photos === $this->photos($keep) ? [] : ['images' => json_encode($photos)]));
            $same->skip(1)->where('user_id', '!=', $this->admin)->each(fn ($set) => $this->merge('hotel_images', $set->id, $keep->id));
        }
    }

    // Same full number(s) and same name. A shared number alone is not enough: families and agents share one.
    private function moveCustomers(): void
    {
        $all = DB::table('customers')->whereIn('user_id', [$this->admin, ...$this->agencies->keys()])
            // Admin's own first, then the newest.
            ->orderByRaw('user_id = ? desc', [$this->admin])->orderByDesc('id')->get();
        $kept = collect();
        foreach ($all as $customer) {
            $numbers = $this->numbers($customer);
            $email = mb_strtolower(trim((string) $customer->email));
            $own = $customer->user_id === $this->admin;
            $target = null;
            $alike = [];
            foreach ($numbers === [] || $own ? [] : $kept as $other) {
                if (! array_intersect($numbers, $this->numbers($other))) {
                    continue;
                }
                $otherEmail = mb_strtolower(trim((string) $other->email));
                if ($this->name($customer->customer) === $this->name($other->customer) && $numbers === $this->numbers($other)
                    && ($email === '' || $otherEmail === '' || $email === $otherEmail)) {
                    $target = $other;
                    break;
                }
                $alike[] = $other;
            }
            if (! $target) {
                foreach ($alike as $other) {
                    $this->conflict('customers', $customer, $other, [], 'Both kept');
                }
                $kept->push($customer);
                $own || DB::table('customers')->where('id', $customer->id)->update(['user_id' => $this->admin]);
                continue;
            }
            if ($email !== '' && blank($target->email)) {
                $target->email = $customer->email;
                DB::table('customers')->where('id', $target->id)->update(['email' => $customer->email]);
            }
            DB::table('custom_packages')->where('customers_id', $customer->id)->update(['customers_id' => $target->id, 'cid' => $target->cid]);
            DB::table('payments')->where('customers_id', $customer->id)->update(['customers_id' => $target->id]);
            $this->merge('customers', $customer->id, $target->id);
        }

        // The package form finds customers by this ID, so two people in one list cannot share it.
        foreach ($kept->groupBy('cid')->filter(fn ($same) => $same->count() > 1) as $cid => $same) {
            $first = $same->firstWhere('user_id', $this->admin) ?? $same->sortBy('id')->first();
            foreach ($same->where('id', '!=', $first->id)->where('user_id', '!=', $this->admin) as $customer) {
                $new = "{$cid}-{$customer->id}";
                DB::table('customers')->where('id', $customer->id)->update(['cid' => $new]);
                DB::table('custom_packages')->where('customers_id', $customer->id)->update(['cid' => $new]);
                $this->conflicts[] = ['customers', $customer->id, $customer->user_id, $customer->customer, "cid: {$cid}", $first->id, $first->user_id, "cid: {$cid}", "Customer ID now {$new}"];
            }
        }
    }

    private function merge(string $table, int $from, int $to): void
    {
        $this->merged[$table][$from] = $to;
        DB::table('consolidated_records')->where('source_table', $table)->where('source_id', $from)->update(['record_id' => $to]);
    }

    // Only the ids change; the prices saved on a package are its own.
    private function remapPackages(): void
    {
        foreach (DB::table('custom_packages')->orderBy('id')->get() as $package) {
            $changes = [];
            foreach (self::REFERENCES as [$column, $field, $table]) {
                $items = $changes[$column] ?? $this->items($package->$column);
                $new = $items;
                foreach ($items as $key => $item) {
                    $id = $field ? $item[$field] ?? null : $item;
                    if (is_scalar($id) && isset($this->merged[$table][$id])) {
                        $field ? $new[$key][$field] = (string) $this->merged[$table][$id] : $new[$key] = (string) $this->merged[$table][$id];
                    }
                }
                if ($new !== $items) {
                    $changes[$column] = $new;
                }
            }
            if ($changes) {
                // Compared by name and price in check() instead.
                $this->touched['custom_packages'][] = $package->id;
                DB::table('custom_packages')->where('id', $package->id)
                    ->update(array_map(fn ($items) => json_encode($items, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), $changes));
            }
        }
    }

    private function removeAccounts(array $after): void
    {
        $ids = $this->agencies->keys();
        $left = array_filter($this->ownedTables(), fn ($table) => $this->owned($table)->exists());
        if ($left) {
            throw new RuntimeException('Check failed: agencies still own records in ' . implode(', ', $left));
        }
        $others = DB::table('users')->whereNotIn('id', $ids)->orderBy('id')->get();
        DB::table('sessions')->whereIn('user_id', $ids)->delete();
        DB::table('password_reset_tokens')->whereIn('email', $this->agencies->pluck('email'))->delete();
        DB::table('users')->whereIn('id', $ids)->delete();
        // Deleting an account also deletes what it owns; this proves it owned nothing.
        if ($this->picture()['counts'] !== $after['counts'] || $others->toJson() !== DB::table('users')->orderBy('id')->get()->toJson()) {
            throw new RuntimeException('Check failed: removing the accounts removed other data too.');
        }
    }

    // ---- Checking ----

    /** Everything that must be the same afterwards, with names instead of ids. */
    private function picture(): array
    {
        $names = [];
        foreach (self::REFERENCES as [, , $table, $name]) {
            $names[$table] ??= DB::table($table)->pluck($name, 'id')->map(fn ($value) => $this->name((string) $value))->all();
        }
        $customers = DB::table('customers')->get()->keyBy('id');
        $categories = DB::table('categories')->pluck('name', 'id');
        $payments = DB::table('payments')->orderBy('id')->get();

        $packages = [];
        foreach (DB::table('custom_packages')->orderBy('id')->get() as $package) {
            $row = Arr::except((array) $package, ['user_id', 'customers_id', 'category_id', 'cid']);
            $items = array_map(fn ($json) => $this->items($json), Arr::only($row, ['rooms', 'cruz', 'addons', 'water_sports']));
            $row['total'] = PackagePrice::calculate($items + $row)['total'];
            foreach (self::REFERENCES as [$column, $field, $table]) {
                $list = is_array($row[$column] ?? null) ? $row[$column] : $this->items($row[$column]);
                foreach ($list as $key => $item) {
                    $id = $field ? $item[$field] ?? null : $item;
                    if (filled($id)) {
                        $value = is_scalar($id) && isset($names[$table][$id]) ? $names[$table][$id] : 'missing ' . json_encode($id);
                        $field ? $list[$key][$field] = $value : $list[$key] = $value;
                    }
                }
                $row[$column] = $list;
            }
            $customer = $customers->get($package->customers_id);
            $row['customer'] = $customer ? [$this->name($customer->customer), $this->numbers($customer) ?: $customer->number] : null;
            $row['category'] = $this->name((string) $categories->get($package->category_id));
            $packages[$package->id] = json_encode($row, JSON_THROW_ON_ERROR);
        }

        $photos = [];
        foreach (DB::table('hotel_images')->get() as $set) {
            foreach ($this->photos($set) as $path) {
                $photos["{$set->hotel_id}|" . $this->fingerprint($path)] = true;
            }
        }
        ksort($photos);
        $counts = [];
        foreach ($this->ownedTables() as $table) {
            $counts[$table] = [DB::table($table)->where('user_id', $this->admin)->count(), $this->owned($table)->count(), DB::table($table)->count()];
        }

        return [
            'packages' => $packages,
            'payments' => $payments->map(fn ($row) => Arr::except((array) $row, ['user_id', 'customers_id'])
                + ['customer' => $this->name((string) $customers->get($row->customers_id)?->customer)])->toJson(),
            'photos' => array_keys($photos),
            // Admin's own records; a photo set or an empty email may be added to.
            'admin' => collect([...array_keys(self::CATALOGUE), ...self::MOVE_ONLY, 'customers', 'hotel_images'])->mapWithKeys(fn ($table) => [$table => DB::table($table)
                ->where('user_id', $this->admin)->get()->keyBy('id')->map(fn ($row) => json_encode(Arr::except((array) $row, ['images', 'email'])))->all()])->all(),
            'user' => json_encode(DB::table('users')->find($this->admin)),
            'counts' => $counts,
        ];
    }

    private function check(array $before, array $after): void
    {
        $failed = [];
        // Photos of a merged hotel belong to the one that is kept.
        $before['photos'] = collect($before['photos'])->map(function ($photo) {
            [$hotel, $file] = explode('|', $photo, 2);

            return ($this->merged['hotels'][$hotel] ?? $hotel) . "|{$file}";
        })->unique()->sort()->values()->all();
        $after['photos'] = collect($after['photos'])->sort()->values()->all();
        foreach ($before['packages'] as $id => $package) {
            if (($after['packages'][$id] ?? null) !== $package) {
                $failed[] = "Package {$id} changed.";
            }
        }
        foreach (['payments' => 'Payments', 'photos' => 'The hotel photos', 'user' => 'The Admin account'] as $part => $label) {
            if ($before[$part] !== $after[$part]) {
                $failed[] = "{$label} changed.";
            }
        }
        foreach ($before['admin'] as $table => $rows) {
            if (array_diff_assoc(Arr::except($rows, $this->touched[$table] ?? []), $after['admin'][$table])) {
                $failed[] = "Admin's own records in {$table} changed.";
            }
        }
        foreach ($before['counts'] as $table => [$admin, $agencies, $all]) {
            $merged = count($this->merged[$table] ?? []);
            if ($after['counts'][$table] !== [$admin + $agencies - $merged, 0, $all - $merged]) {
                $failed[] = "The number of records in {$table} is not right.";
            }
        }
        foreach ($after['admin']['customers'] as $id => $row) {
            $cids[json_decode($row)->cid][] = $id;
        }
        if (count(array_filter($cids ?? [], fn ($ids) => count($ids) > 1)) > count(array_filter(array_count_values(
            array_map(fn ($row) => json_decode($row)->cid, $before['admin']['customers'])), fn ($count) => $count > 1))) {
            $failed[] = 'Two customers have the same customer ID.';
        }
        array_push($failed, ...$this->brokenLinks());
        if ($failed) {
            throw new RuntimeException("Check failed:\n- " . implode("\n- ", array_slice($failed, 0, 30)));
        }
        $this->info('Checked: ' . count($after['packages']) . ' packages keep their total, dates, customer, items and payments; ' . count(array_unique(array_map(fn ($photo) => explode('|', $photo, 2)[1], $after['photos']))) . ' different hotel photos kept; no broken links.');
    }

    private function verifyEarlierRun(): int
    {
        $records = DB::table('consolidated_records');
        $agencies = (clone $records)->where('source_table', 'users')->pluck('source_id');
        if ($agencies->isEmpty()) {
            throw new RuntimeException('--apply has not been run yet.');
        }
        $failed = $this->brokenLinks();
        foreach (DB::table('users')->whereIn('id', $agencies)->pluck('email') as $email) {
            $failed[] = "The login {$email} still exists.";
        }
        foreach ($this->ownedTables() as $table) {
            if (DB::table($table)->whereIn('user_id', $agencies)->exists()) {
                $failed[] = "Former agencies still own records in {$table}.";
            }
        }
        $price = fn (array $row) => PackagePrice::calculate(array_map(fn ($json) => $this->items($json), Arr::only($row, ['rooms', 'cruz', 'addons', 'water_sports'])) + $row)['total'];
        $moved = (clone $records)->where('source_table', 'custom_packages')->pluck('original', 'source_id');
        $now = DB::table('custom_packages')->whereIn('id', $moved->keys())->get()->keyBy('id');
        foreach ($moved as $id => $original) {
            if (! $now->has($id)) {
                $failed[] = "Package {$id} does not exist any more.";
            } elseif (abs($price((array) $now[$id]) - $price(json_decode($original, true))) > 0.001) {
                $failed[] = "Package {$id} has another total than before (someone may have edited it since).";
            }
        }
        $missing = $this->missingImages();
        foreach ($missing as $path) {
            $this->warn("Photo file missing: {$path}");
        }
        foreach ($failed as $problem) {
            $this->error($problem);
        }
        $this->line("{$agencies->count()} agencies moved, {$moved->count()} packages checked, " . count($missing) . ' photo files missing, ' . count($failed) . ' problems.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** Database links, payments and the ids inside packages that point to nothing. */
    private function brokenLinks(): array
    {
        $broken = [];
        foreach ($this->tables() as $table) {
            foreach ($this->links($table) as [$column, $parent, $parentKey]) {
                $count = DB::table("{$table} as child")->whereNotNull("child.{$column}")
                    ->whereNotExists(fn ($query) => $query->from("{$parent} as parent")->whereColumn("parent.{$parentKey}", "child.{$column}"))->count();
                if ($count) {
                    $broken[] = "{$count} records in {$table} have a {$column} that does not exist.";
                }
            }
        }
        $packages = DB::table('custom_packages')->get()->keyBy('id');
        foreach (DB::table('payments')->get() as $payment) {
            if (! $packages->has($payment->custom_package)) {
                $broken[] = "Payment {$payment->id} belongs to package {$payment->custom_package}, which does not exist.";
            }
        }
        foreach (self::REFERENCES as [$column, $field, $table]) {
            $ids = DB::table($table)->pluck('id', 'id');
            foreach ($packages as $package) {
                foreach ($this->items($package->$column) as $item) {
                    $id = $field ? $item[$field] ?? null : $item;
                    if (filled($id) && ! (is_scalar($id) && $ids->has($id))) {
                        // Deleting a price item from a list leaves this behind and the page copes with it.
                        $this->warnings["{$package->id}{$table}" . json_encode($id)] = "Package {$package->id} uses {$table} " . json_encode($id) . ', which was deleted earlier.';
                    }
                }
            }
        }

        return $broken;
    }

    /** @return array<array{string, string, string}> column, linked table, linked column */
    private function links(string $table): array
    {
        if (DB::getDriverName() === 'sqlite') {
            return array_map(fn ($key) => [$key['columns'][0], $key['foreign_table'], $key['foreign_columns'][0]], Schema::getForeignKeys($table));
        }
        // Schema::getForeignKeys() searches every database on the server, which is slow on shared hosting.
        preg_match_all('/FOREIGN KEY \(`(\w+)`\) REFERENCES `(\w+)` \(`(\w+)`\)/', $this->createStatement($table), $links, PREG_SET_ORDER);

        return array_map(fn ($link) => array_slice($link, 1), $links);
    }

    private function createStatement(string $table): string
    {
        return ((array) DB::selectOne("SHOW CREATE TABLE `{$table}`"))['Create Table'];
    }

    private function missingImages(): array
    {
        return DB::table('hotel_images')->get()->flatMap(fn ($set) => $this->photos($set))
            ->concat(DB::table('users')->whereNotNull('logo')->where('logo', '!=', '')->pluck('logo'))
            ->unique()->reject(fn ($path) => Storage::disk('public')->exists($path))->values()->all();
    }

    // ---- Comparing ----

    private function values(object $row, array $keys): array
    {
        $values = Arr::except((array) $row, ['id', 'user_id', 'created_at', 'updated_at', ...$keys]);
        ksort($values);

        // "5000.00" is "5000", and an empty field is an empty field.
        return array_map(fn ($value) => match (true) {
            is_numeric($value) => (float) $value,
            is_array($list = json_decode((string) $value, true)) => json_encode($list),
            default => trim((string) $value),
        }, $values);
    }

    // "Sea Shell" and "sea-shell " are the same, "1-2" and "12" are not.
    private function name(string $name): string
    {
        $name = preg_replace('/(?<=\d)[^\p{L}\p{M}\p{N}]+(?=\d)/u', '_', mb_strtolower($name));

        return preg_replace('/[^\p{L}\p{M}\p{N}_]+/u', '', $name) ?: trim($name);
    }

    private function text(?string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', preg_replace('/^[\s•]+/u', '', mb_strtolower((string) $text))));
    }

    /** Full numbers only, without India's country code. */
    private function numbers(object $customer): array
    {
        $numbers = array_filter(array_map(function ($number) {
            $number = ltrim(preg_replace('/\D/', '', $number), '0');

            return strlen($number) === 12 && str_starts_with($number, '91') ? substr($number, 2) : $number;
        }, preg_split('/[,\/]/', (string) $customer->number)), fn ($number) => strlen($number) >= 10);
        sort($numbers);

        return array_values(array_unique($numbers));
    }

    private function items(?string $json): array
    {
        return json_decode((string) $json, true) ?: [];
    }

    private function photos(object $set): array
    {
        return array_values(array_filter($this->items($set->images), is_string(...)));
    }

    // The same picture uploaded twice has two names but one content.
    private function fingerprint(string $path): string
    {
        static $known = [];

        return $known[$path] ??= Storage::disk('public')->exists($path) ? md5_file(Storage::disk('public')->path($path)) : $path;
    }

    private function conflict(string $table, object $row, object $other, array $keys, string $result): void
    {
        $label = implode(', ', array_map(fn ($key) => $row->$key, $keys)) ?: $row->customer;
        $mine = Arr::except((array) $row, ['id', 'user_id', 'created_at', 'updated_at', 'cid', ...$keys]);
        $different = array_filter($mine, fn ($value, $field) => trim((string) $value) !== trim((string) $other->$field), ARRAY_FILTER_USE_BOTH);
        $show = fn (object $from) => collect(array_keys($different))->map(fn ($field) => "{$field}: {$from->$field}")->join('; ');
        $this->conflicts[] = [$table, $row->id, $row->user_id, $label, $show($row), $other->id, $other->user_id, $show($other), $result];
    }

    // ---- Tables, backup and report ----

    private function tables(): array
    {
        return collect(Schema::getTables())
            ->filter(fn ($table) => DB::getDriverName() === 'sqlite' || $table['schema'] === DB::getDatabaseName())
            ->pluck('name')->reject(fn ($name) => str_starts_with($name, 'sqlite_'))->values()->all();
    }

    private function ownedTables(): array
    {
        return $this->ownedTables ??= array_values(array_filter($this->tables(), fn ($table) => ! in_array($table, self::IGNORED, true) && Schema::hasColumn($table, 'user_id')));
    }

    private ?array $ownedTables = null;

    private function folder(string $suffix = ''): string
    {
        $folder = storage_path('app/backups/consolidation-' . now()->format('Ymd-His') . $suffix);
        // It holds customers' details and password hashes.
        File::makeDirectory($folder, 0700, true, true);

        return $folder;
    }

    // In PHP, because shared hosting often blocks mysqldump.
    private function backUp(string $folder): void
    {
        $this->line('Making the backup...');
        $file = fopen("{$folder}/database.sql", 'w');
        chmod("{$folder}/database.sql", 0600);
        $write = function (string $sql) use ($file) {
            if (fwrite($file, $sql) !== strlen($sql)) {
                throw new RuntimeException('The backup could not be written. Is the disk full?');
            }
        };
        $mysql = DB::getDriverName() !== 'sqlite';
        $quote = $mysql ? '`' : '"';
        $rows = 0;

        $write($mysql ? "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET TIME_ZONE='+00:00';\n" : "PRAGMA foreign_keys=OFF;\n");
        if ($mysql) {
            $zone = DB::selectOne('select @@session.time_zone zone')->zone;
            DB::statement("SET time_zone='+00:00'");
        }
        foreach ($this->tables() as $table) {
            $create = $mysql ? $this->createStatement($table)
                : DB::table('sqlite_master')->where('type', 'table')->where('name', $table)->value('sql');
            $write("DROP TABLE IF EXISTS {$quote}{$table}{$quote};\n{$create};\n");
            $count = 0;
            foreach (DB::table($table)->get() as $row) {
                $values = array_map(fn ($value) => $value === null ? 'NULL' : DB::getPdo()->quote((string) $value), (array) $row);
                $write("INSERT INTO {$quote}{$table}{$quote} ({$quote}" . implode("{$quote},{$quote}", array_keys($values)) . "{$quote}) VALUES (" . implode(',', $values) . ");\n");
                $count++;
            }
            if ($count !== DB::table($table)->count()) {
                throw new RuntimeException("The backup of {$table} is not complete. Someone may be using the site; try again.");
            }
            $rows += $count;
        }
        $write($mysql ? "SET FOREIGN_KEY_CHECKS=1;\n-- Backup complete\n" : "-- Backup complete\n");
        fclose($file);
        $mysql && DB::statement('SET time_zone=?', [$zone]);

        $files = 0;
        $uploads = Storage::disk('public')->path('');
        foreach (Storage::disk('public')->allFiles() as $path) {
            File::ensureDirectoryExists(dirname("{$folder}/files/{$path}"), 0700);
            if (! copy($uploads . $path, "{$folder}/files/{$path}") || md5_file($uploads . $path) !== md5_file("{$folder}/files/{$path}")) {
                throw new RuntimeException("The file {$path} could not be backed up.");
            }
            $files++;
        }
        $this->info("Backup saved: {$rows} records and {$files} files in {$folder}");
    }

    private function saveReport(string $folder, array $before, array $after): void
    {
        $counts = collect($before)->map(fn ($count, $table) => ['table' => $table, 'admin_before' => $count[0], 'agencies_before' => $count[1],
            'duplicates_merged' => count($this->merged[$table] ?? []), 'admin_after' => $after[$table][0]])->values()->all();
        $this->table(['Table', 'Admin before', 'Agencies before', 'Duplicates merged', 'Admin after'], $counts);

        $heads = ['table', 'id', 'agency_id', 'name', 'value', 'other_id', 'other_owner_id', 'other_value', 'result'];
        $csv = fopen("{$folder}/conflicts.csv", 'w');
        // Excel needs the mark to read ₹ and Hindi; a leading = would run as a formula.
        fwrite($csv, "\u{FEFF}");
        foreach ([$heads, ...$this->conflicts] as $line) {
            fputcsv($csv, array_map(fn ($value) => preg_replace('/^(?=[=+\-@])/', "'", (string) $value), $line), escape: '');
        }
        fclose($csv);
        $warnings = array_values($this->warnings);
        File::put("{$folder}/report.json", json_encode(['applied' => (bool) $this->option('apply'), 'admin_id' => $this->admin, 'agencies' => $this->agencies->pluck('name', 'id'),
            'counts' => $counts, 'merged_ids' => $this->merged, 'warnings' => $warnings,
            'conflicts' => array_map(fn ($line) => array_combine($heads, $line), $this->conflicts)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        foreach (array_slice($warnings, 0, 15) as $warning) {
            $this->warn($warning);
        }
        $this->line(count($warnings) . ' warnings and ' . count($this->conflicts) . " differences to review. Report: {$folder}");
        foreach (collect($this->conflicts)->countBy(fn ($line) => "{$line[0]}: " . (str_starts_with($line[8], 'Customer ID') ? 'customer ID changed' : $line[8])) as $what => $count) {
            $this->line("  {$what} ({$count})");
        }
    }
}
