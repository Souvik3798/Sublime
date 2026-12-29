<?php

use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->migration = require database_path('migrations/2026_12_29_160000_move_trip_details_from_customers_to_custom_packages.php');
    $this->migration->down();
    [$this->one, $this->two] = User::factory(2)->create(['is_admin' => false]);
    $this->customer = fn (User $user, string $name, string $number, int $adults, string $arrives) => DB::table('customers')->insertGetId([
        'customer' => $name, 'cid' => uniqid(), 'number' => $number, 'adults' => $adults, 'childgreaterthan5' => 1, 'childlessthan5' => 0,
        'dateofarrival' => $arrives, 'dateofdeparture' => '2027-09-01', 'user_id' => $user->id]);
    $this->package = fn (int $customer, User $user) => CustomPackage::create(['customers_id' => $customer, 'cid' => 'x', 'days' => 5, 'nights' => 4, 'name' => 'E',
        'category_id' => Category::create(['name' => 'H', 'user_id' => $user->id])->id, 'inclusions' => [], 'exclusions' => [], 'itinerary' => [], 'rooms' => [],
        'cruz' => [], 'vehicle' => [], 'luggage' => 0, 'place' => [], 'fee' => 0, 'price' => 0, 'margin' => 0, 'user_id' => $user->id]);

    $this->first = ($this->customer)($this->one, 'Asha Rao', '9876543210', 2, '2027-01-10');
    $this->again = ($this->customer)($this->one, 'asha  RAO', '+91 98765 43210', 5, '2027-08-01');
    $this->family = ($this->customer)($this->one, 'Ravi Rao', '9876543210', 3, '2027-02-01');
    $this->elsewhere = ($this->customer)($this->two, 'Asha Rao', '9876543210', 4, '2027-03-01');
    $this->january = ($this->package)($this->first, $this->one);
    $this->august = ($this->package)($this->again, $this->one);
    $this->paid = payment::create(['customers_id' => $this->first, 'custom_package' => $this->january->id, 'hotel_type' => '', 'total_amount' => 10,
        'amount_paid' => 5, 'payment_date' => '2027-01-01', 'bank' => 'UPI', 'user_id' => $this->one->id]);
});

it('moves dates and people into each package and merges only the same person', function () {
    $this->migration->up();

    expect($this->january->fresh())->adults->toEqual(2)->childgreaterthan5->toEqual(1)->customers_id->toBe($this->again)
        ->and($this->january->fresh()->dateofarrival->toDateString())->toBe('2027-01-10')
        ->and($this->august->fresh())->adults->toEqual(5)->customers_id->toBe($this->again)
        ->and($this->august->fresh()->dateofarrival->toDateString())->toBe('2027-08-01')
        ->and($this->paid->fresh()->customers_id)->toEqual($this->again)
        ->and(Customers::orderBy('id')->pluck('id')->all())->toBe([$this->again, $this->family, $this->elsewhere])
        ->and(Schema::hasColumn('customers', 'adults'))->toBeFalse()
        ->and(DB::table('customers_backup_2026_12')->count())->toBe(4);
});

it('can be repeated after it stopped halfway, and undone', function () {
    // As if it stopped after copying: the packages have the columns, the customers still have theirs.
    Schema::table('custom_packages', function ($table) {
        foreach (['adults', 'childgreaterthan5', 'childlessthan5'] as $column) {
            $table->unsignedInteger($column)->default(0);
        }
        $table->date('dateofarrival')->nullable();
        $table->date('dateofdeparture')->nullable();
    });
    $this->migration->up();
    $this->migration->up();
    expect($this->august->fresh()->adults)->toEqual(5)->and(Customers::count())->toBe(3);

    $this->migration->down();
    expect(DB::table('customers')->find($this->family))->adults->toEqual(3)->dateofarrival->toBe('2027-02-01')
        ->and(Schema::hasColumn('custom_packages', 'adults'))->toBeFalse();
});

it('changes nothing when a saved date cannot be read', function () {
    DB::table('customers')->where('id', $this->family)->update(['dateofarrival' => 'soon-ish']);

    expect(fn () => $this->migration->up())->toThrow(Exception::class)
        ->and(Schema::hasColumn('custom_packages', 'adults'))->toBeFalse()
        ->and(DB::table('customers')->count())->toBe(4);
});
