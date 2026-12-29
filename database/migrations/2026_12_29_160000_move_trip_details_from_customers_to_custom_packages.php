<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dates and people belong to a trip, not to a person. Order matters: nothing is removed from customers until every
 * package is proven to hold the same details. MySQL cannot undo table changes, so a run that stops can be repeated.
 */
return new class extends Migration
{
    private const PEOPLE = ['adults', 'childgreaterthan5', 'childlessthan5'];

    private const DATES = ['dateofarrival', 'dateofdeparture'];

    private const BACKUP = 'customers_backup_2026_12';

    public function up(): void
    {
        if (Schema::hasColumn('customers', 'adults')) {
            // Read first: an unreadable date stops here, before anything has changed.
            $trips = DB::table('customers')->get()->mapWithKeys(fn ($customer) => [$customer->id => $this->trip($customer)]);
            $this->addPackageColumns();

            foreach (DB::table('custom_packages')->pluck('customers_id', 'id') as $package => $customer) {
                // Not through the model, so "last updated" stays as it was.
                DB::table('custom_packages')->where('id', $package)->update($trips[$customer]);
            }
            foreach (DB::table('custom_packages')->get() as $package) {
                if ($this->trip($package) !== $trips[$package->customers_id]) {
                    throw new RuntimeException("Stopped: package {$package->id} was not copied correctly. Nothing was removed.");
                }
            }

            $this->backUpCustomers();
            DB::transaction(fn () => $this->mergeRepeatedCustomers());
            Schema::table('customers', fn (Blueprint $table) => $table->dropColumn([...self::PEOPLE, ...self::DATES]));
        }

        if (! Schema::hasColumn('customers', 'email')) {
            Schema::table('customers', fn (Blueprint $table) => $table->string('email')->nullable());
        }
    }

    private function trip(object $row): array
    {
        $trip = [];
        foreach (self::PEOPLE as $column) {
            $trip[$column] = (int) $row->$column;
        }
        foreach (self::DATES as $column) {
            $trip[$column] = blank($row->$column) ? null : Carbon::parse($row->$column)->toDateString();
        }

        return $trip;
    }

    private function addPackageColumns(): void
    {
        if (Schema::hasColumn('custom_packages', 'adults')) {
            return;
        }
        Schema::table('custom_packages', function (Blueprint $table) {
            foreach (self::PEOPLE as $column) {
                $table->unsignedInteger($column)->default(0);
            }
            foreach (self::DATES as $column) {
                $table->date($column)->nullable();
            }
        });
    }

    private function backUpCustomers(): void
    {
        $customers = DB::table('customers')->count();
        if (! $customers || Schema::hasTable(self::BACKUP)) {
            return;
        }
        DB::statement('create table ' . self::BACKUP . ' as select * from customers');
        if (DB::table(self::BACKUP)->count() !== $customers) {
            Schema::drop(self::BACKUP);
            throw new RuntimeException('Stopped: the safety copy of the customers is not complete. Nothing was removed.');
        }
    }

    // Same agency, same number and same name. A shared number alone is not enough: families and agents share one.
    private function mergeRepeatedCustomers(): void
    {
        $key = function ($customer) {
            $number = ltrim(preg_replace('/\D/', '', $customer->number), '0');
            $name = preg_replace('/[^\p{L}\p{M}]+/u', '', mb_strtolower($customer->customer));

            return strlen($number) >= 10 && $name !== '' ? "{$customer->user_id}|{$name}|" . substr($number, -10) : null;
        };

        DB::table('customers')->orderBy('id')->get()->filter($key)->groupBy($key)->each(function ($same) {
            $keep = $same->last();
            $repeated = $same->pluck('id')->reject(fn ($id) => $id === $keep->id)->values();
            if ($repeated->isEmpty()) {
                return;
            }
            // Deleting a customer deletes their packages, so those move first.
            DB::table('custom_packages')->whereIn('customers_id', $repeated)->update(['customers_id' => $keep->id, 'cid' => $keep->cid]);
            DB::table('payments')->whereIn('customers_id', $repeated)->update(['customers_id' => $keep->id]);
            DB::table('customers')->whereIn('id', $repeated)->delete();
        });
    }

    // Repeated customers stay merged; every remaining one gets back the dates and people it had.
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            foreach (self::PEOPLE as $column) {
                $table->integer($column)->default(0);
            }
            foreach (self::DATES as $column) {
                $table->string($column)->default('');
            }
            $table->dropColumn('email');
        });

        $columns = ['id', ...self::PEOPLE, ...self::DATES];
        $saved = Schema::hasTable(self::BACKUP) ? DB::table(self::BACKUP)->get($columns) : collect();
        $newer = DB::table('custom_packages')->orderBy('id')->get(['customers_id as id', ...self::PEOPLE, ...self::DATES]);
        foreach ($saved->concat($newer) as $trip) {
            DB::table('customers')->where('id', $trip->id)
                ->update(array_map(fn ($value) => $value ?? '', array_diff_key((array) $trip, ['id' => 0])));
        }

        Schema::table('custom_packages', fn (Blueprint $table) => $table->dropColumn([...self::PEOPLE, ...self::DATES]));
        Schema::dropIfExists(self::BACKUP);
    }
};
