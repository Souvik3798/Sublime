<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Old packages and templates use other agencies' categories and customers. Those are missing from the agency's own
 * lists, and deleting one deletes its packages, so one agency could delete another's packages.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Terms longer than 255 letters and cab totals above 9,99,999 did not fit.
        foreach (['refunds', 'kindlynotes', 'termsandconditions'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->text('point')->change());
        }
        Schema::table('custom_packages', function (Blueprint $table) {
            $table->decimal('price', 12, 2)->change();
            $table->decimal('luggage', 12, 2)->change();
        });

        DB::transaction(function () {
            foreach (['custom_packages', 'package_templates'] as $table) {
                $borrowed = DB::table($table)->join('categories', 'categories.id', '=', "{$table}.category_id")
                    ->whereColumn('categories.user_id', '!=', "{$table}.user_id")
                    ->distinct()->get(["{$table}.user_id as agency", 'categories.id', 'categories.name']);

                foreach ($borrowed as $category) {
                    DB::table($table)->where('user_id', $category->agency)->where('category_id', $category->id)
                        ->update(['category_id' => $this->ownCategory($category->agency, trim($category->name))]);
                }
            }

            $borrowed = DB::table('custom_packages')->join('customers', 'customers.id', '=', 'custom_packages.customers_id')
                ->whereColumn('customers.user_id', '!=', 'custom_packages.user_id')
                ->get(['custom_packages.id as package', 'custom_packages.user_id as agency', 'customers.*']);
            foreach ($borrowed as $customer) {
                $own = $this->ownCustomer($customer);
                DB::table('custom_packages')->where('id', $customer->package)->update(['customers_id' => $own->id, 'cid' => $own->cid]);
                DB::table('payments')->where('custom_package', $customer->package)->update(['customers_id' => $own->id]);
            }
        });
    }

    private function ownCustomer(object $customer): object
    {
        $same = DB::table('customers')->where('user_id', $customer->agency)->where('number', $customer->number)
            ->where('customer', $customer->customer)->latest('id')->first();
        if ($same) {
            return $same;
        }
        $copy = ['user_id' => $customer->agency, 'cid' => Str::random(10)] + Arr::except((array) $customer, ['id', 'package', 'agency']);

        return DB::table('customers')->find(DB::table('customers')->insertGetId($copy));
    }

    private function ownCategory(int $agency, string $name): int
    {
        $own = DB::table('categories')->where('user_id', $agency)->orderBy('id')->get()
            ->first(fn ($category) => mb_strtolower(trim($category->name)) === mb_strtolower($name));

        return $own->id ?? DB::table('categories')->insertGetId(['name' => $name, 'user_id' => $agency, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Nothing to undo: the packages keep a category and customer with the same name.
    }
};
