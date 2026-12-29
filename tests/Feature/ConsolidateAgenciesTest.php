<?php

use App\Models\Addon;
use App\Models\Cab;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\destination;
use App\Models\Hotel;
use App\Models\HotelCategory;
use App\Models\HotelImage;
use App\Models\payment;
use App\Models\Refund;
use App\Models\RoomCategory;
use App\Models\User;
use App\Support\CustomerPage;
use App\Support\PackagePrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->storage = sys_get_temp_dir() . '/tourcraft-' . uniqid();
    File::makeDirectory("{$this->storage}/framework/views", 0700, true);
    app()->useStoragePath($this->storage);
    config(['app.maintenance.driver' => 'cache', 'app.maintenance.store' => 'array']);

    $this->admin = User::factory()->create(['email' => 'admin@gmail.com', 'is_admin' => true]);
    [$this->one, $this->two] = User::factory(2)->create(['is_admin' => false]);
    $this->ids = "{$this->one->id},{$this->two->id}";

    // One shared hotel, with each agency's own room price and photos.
    foreach (['a', 'b', 'c'] as $photo) {
        Storage::disk('public')->put("uploads/Hotel/{$photo}.jpg", $photo);
    }
    Storage::disk('public')->put('uploads/Hotel/a-again.jpg', 'a');
    $place = destination::create(['Title' => 'Havelock', 'user_id' => $this->one->id, 'approved_at' => now()]);
    $type = HotelCategory::create(['category' => 'Deluxe', 'user_id' => $this->one->id, 'approved_at' => now()]);
    $this->hotel = Hotel::create(['hotelName' => 'Sea Shell', 'destination_id' => $place->id, 'hotel_category_id' => $type->id, 'user_id' => $this->two->id, 'approved_at' => now()]);
    $room = fn (User $user, string $rate) => RoomCategory::create(['category' => 'Garden View', 'hotel_id' => $this->hotel->id, 'user_id' => $user->id,
        'cp' => $rate, 'ap' => '3000', 'map' => '2500']);
    $this->rooms = [$room($this->one, '2000'), $room($this->two, '2000.00')];
    HotelImage::create(['hotel_id' => $this->hotel->id, 'images' => ['uploads/Hotel/a.jpg', 'uploads/Hotel/b.jpg'], 'user_id' => $this->one->id]);
    HotelImage::create(['hotel_id' => $this->hotel->id, 'images' => ['uploads/Hotel/a-again.jpg', 'uploads/Hotel/c.jpg'], 'user_id' => $this->two->id]);

    $cab = fn (User $user, string $title, int $price) => Cab::create(['Title' => $title, 'price' => [['vehicle_type' => '7', 'price' => $price]], 'user_id' => $user->id]);
    $this->cabs = [$cab($this->one, 'Airport Pickup', 500), $cab($this->two, 'airport-pickup', 500)];
    $this->jail = [$cab($this->one, 'Cellular Jail', 500), $cab($this->two, 'Cellular Jail', 350)];
    $this->dinner = [Addon::create(['name' => 'Candle Light Dinner', 'price' => 1500, 'user_id' => $this->admin->id]),
        Addon::create(['name' => 'Candle light dinner', 'price' => 4500, 'user_id' => $this->two->id])];

    foreach ([[$this->admin, 'Admin rule'], [$this->one, 'No refund within 7 days'], [$this->two, 'No refund within 15 days'], [$this->two, 'admin  rule']] as [$user, $point]) {
        Refund::create(['point' => $point, 'user_id' => $user->id]);
    }

    $this->customer = fn (User $user, string $name, string $number, string $cid) => Customers::create(['customer' => $name, 'number' => $number, 'cid' => $cid, 'user_id' => $user->id]);
    $this->asha = [($this->customer)($this->one, 'Asha Rao', '9876543210', 'same'), ($this->customer)($this->two, 'asha RAO', '+91 98765 43210', 'same')];
    $this->ravi = ($this->customer)($this->two, 'Ravi Rao', '9876543210', 'same');

    $this->package = fn (User $user, Customers $customer, int $item) => CustomPackage::create([
        'customers_id' => $customer->id, 'cid' => $customer->cid, 'user_id' => $user->id, 'adults' => 2, 'childgreaterthan5' => 0, 'childlessthan5' => 0,
        'dateofarrival' => '2027-01-10', 'dateofdeparture' => '2027-01-12', 'days' => 3, 'nights' => 2, 'name' => 'Honeymoon',
        'category_id' => Category::firstOrCreate(['name' => 'Honeymoon', 'user_id' => $user->id])->id,
        'inclusions' => [], 'exclusions' => [], 'itinerary' => [['days' => '1', 'name' => 'Arrive', 'destination' => 'Havelock']], 'cruz' => [],
        'rooms' => [['location' => (string) $place->id, 'days' => '1', 'no_of_room' => 1, 'hotel_type' => (string) $type->id, 'hotel_name' => (string) $this->hotel->id,
            'room_type' => (string) $this->rooms[$item]->id, 'meal_plan' => 'cp', 'price' => 1234]],
        'vehicle' => [(string) $this->cabs[$item]->id, (string) $this->jail[$item]->id], 'price' => 850, 'luggage' => 0, 'place' => [], 'fee' => 0,
        'addons' => $item ? [['days' => '1', 'addon' => (string) $this->dinner[1]->id, 'price' => 4500]] : [], 'margin' => 100, 'voucher' => $item,
    ]);
    $this->packages = [($this->package)($this->one, $this->asha[0], 0), ($this->package)($this->two, $this->asha[1], 1), ($this->package)($this->two, $this->asha[1], 1)];
    $this->paid = payment::create(['customers_id' => $this->asha[0]->id, 'custom_package' => $this->packages[0]->id, 'hotel_type' => (string) $type->id,
        'total_amount' => 2284, 'amount_paid' => 500, 'payment_date' => '2027-01-01', 'bank' => 'UPI', 'user_id' => $this->one->id]);

    $this->everything = fn () => collect(['users', 'categories', 'cabs', 'addons', 'refunds', 'hotels', 'room_categories', 'hotel_images', 'customers', 'custom_packages', 'payments', 'consolidated_records'])
        ->map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson())->all();
    $this->apply = function () {
        app()->maintenanceMode()->activate([]);

        return $this->artisan('tourcraft:consolidate-agencies', ['--apply' => true, '--agencies' => $this->ids])
            ->expectsConfirmation('Move everything to Admin and remove these 2 logins?', 'yes');
    };
    $this->report = fn () => json_decode(file_get_contents(glob("{$this->storage}/app/backups/*/report.json")[0]), true);
});

afterEach(function () {
    app()->maintenanceMode()->deactivate();
    File::deleteDirectory($this->storage);
});

it('changes nothing in a dry run, and says what would change', function () {
    $before = ($this->everything)();
    $this->artisan('tourcraft:consolidate-agencies')->assertSuccessful();

    expect(($this->everything)())->toBe($before)
        ->and(collect(($this->report)()['counts'])->firstWhere('table', 'custom_packages'))->toMatchArray(['agencies_before' => 3, 'duplicates_merged' => 0, 'admin_after' => 3]);
});

it('merges real duplicates and keeps both of two different prices', function () {
    ($this->apply)()->assertSuccessful();

    expect(User::pluck('id')->all())->toBe([$this->admin->id])
        ->and(Cab::where('Title', 'Airport Pickup')->count())->toBe(1)
        ->and(Cab::where('Title', 'Cellular Jail')->get()->pluck('price.0.price')->all())->toEqual([500, 350])
        ->and(Category::count())->toBe(1)
        ->and(RoomCategory::count())->toBe(1)
        ->and(DB::table('consolidated_records')->where('source_table', 'cabs')->where('source_id', $this->cabs[1]->id)->value('record_id'))->toEqual($this->cabs[0]->id);
});

it('keeps the Admin price and reports the other one', function () {
    ($this->apply)()->assertSuccessful();
    $difference = collect(($this->report)()['conflicts'])->firstWhere('table', 'addons');

    expect(Addon::pluck('price')->all())->toEqual([1500])
        ->and($difference)->toMatchArray(['value' => 'price: 4500', 'other_value' => 'price: 1500', 'result' => 'Admin value kept'])
        ->and(DB::table('consolidated_records')->where('source_table', 'addons')->value('original'))->toContain('4500')
        // The customer still pays what was quoted.
        ->and($this->packages[1]->fresh()->addons[0])->toMatchArray(['addon' => (string) $this->dinner[0]->id, 'price' => 4500]);
});

it('keeps the shared hotel once with every different photo', function () {
    ($this->apply)()->assertSuccessful();

    expect(Hotel::sole())->id->toBe($this->hotel->id)->user_id->toBe($this->admin->id)
        ->and(HotelImage::sole()->images)->toBe(['uploads/Hotel/a.jpg', 'uploads/Hotel/b.jpg', 'uploads/Hotel/c.jpg']);
    Storage::disk('public')->assertExists('uploads/Hotel/a-again.jpg');
});

it('keeps every package, its link, total, payments and its own refund rules', function () {
    $total = fn () => collect($this->packages)->map(fn ($package) => PackagePrice::calculate($package->fresh()->attributesToArray())['total'])->all();
    $before = $total();
    $link = URL::signedRoute('CustomPackage.pdf.view', $this->packages[1], absolute: false);
    $own = ($this->customer)($this->admin, 'New Guest', '9000000001', 'new');
    ($this->apply)()->assertSuccessful();
    app()->maintenanceMode()->deactivate();

    $new = ($this->package)($this->admin, $own, 0);
    $refunds = fn (CustomPackage $package) => CustomerPage::data($package->fresh())['refunds']->all();
    expect($total())->toBe($before)
        ->and(CustomPackage::whereIn('id', collect($this->packages)->pluck('id'))->where('user_id', $this->admin->id)->count())->toBe(3)
        ->and($this->packages[1]->fresh()->rooms[0]['room_type'])->toBe((string) $this->rooms[0]->id)
        ->and($this->paid->fresh())->user_id->toEqual($this->admin->id)->customers_id->toEqual($this->packages[0]->fresh()->customers_id)
        ->and($refunds($this->packages[0]))->toBe(['No refund within 7 days'])
        ->and($refunds($this->packages[1]))->toBe(['Admin rule', 'No refund within 15 days'])
        ->and($refunds($new))->toBe(['Admin rule']);
    $this->get($link)->assertOk()->assertSee('Garden View')->assertSee('No refund within 15 days');
});

it('merges a customer only when both name and number match', function () {
    ($this->apply)()->assertSuccessful();

    expect(Customers::pluck('customer')->all())->toBe(['asha RAO', 'Ravi Rao'])
        ->and(Customers::pluck('cid')->unique())->toHaveCount(2)
        ->and(collect($this->packages)->map(fn ($package) => $package->fresh()->customers_id)->unique()->all())->toEqual([$this->asha[1]->id])
        ->and(DB::table('consolidated_records')->where('source_table', 'customers')->where('source_id', $this->asha[0]->id)->first())
        ->agency_id->toEqual($this->one->id)->original->toContain('Asha Rao');
});

it('undoes everything when a check fails', function () {
    // Something outside the command changes a quoted price while it runs.
    DB::statement('create trigger spoil after update of user_id on custom_packages begin update custom_packages set margin = 999 where id = new.id; end');
    $before = ($this->everything)();
    ($this->apply)()->expectsOutputToContain('Check failed')->assertFailed();

    expect(($this->everything)())->toBe($before);
});

it('stops before starting when something is not safe', function (Closure $spoil, string $message) {
    $spoil->call($this);
    $before = ($this->everything)();
    $this->artisan('tourcraft:consolidate-agencies')->expectsOutputToContain($message)->assertFailed();
    expect(($this->everything)())->toBe($before);
})->with([
    'a missing photo' => [fn () => Storage::disk('public')->delete('uploads/Hotel/c.jpg'), 'photo files are missing'],
    'a staff login' => [fn () => User::factory()->create(['agency_id' => $this->one->id]), 'Staff login'],
    'a payment without package' => [fn () => DB::table('payments')->update(['custom_package' => '9999']), 'which does not exist'],
]);

it('needs a closed site and the agency ids before it applies', function () {
    $this->artisan('tourcraft:consolidate-agencies', ['--apply' => true])->expectsOutputToContain('--agencies=')->assertFailed();
    $this->artisan('tourcraft:consolidate-agencies', ['--apply' => true, '--agencies' => $this->ids])->expectsOutputToContain('artisan down')->assertFailed();
    $this->artisan('tourcraft:consolidate-agencies', ['--agencies' => (string) $this->admin->id])->assertFailed();
    expect(User::count())->toBe(3);
});

it('backs up first, verifies, and does nothing the second time', function () {
    ($this->apply)()->assertSuccessful();
    $folder = glob("{$this->storage}/app/backups/*")[0];
    expect(file_get_contents("{$folder}/database.sql"))->toContain($this->two->email)->toEndWith("-- Backup complete\n")
        ->and(file_get_contents("{$folder}/files/uploads/Hotel/c.jpg"))->toBe('c');

    $this->artisan('tourcraft:consolidate-agencies', ['--verify' => true])->assertSuccessful();
    $after = ($this->everything)();
    $this->artisan('tourcraft:consolidate-agencies', ['--apply' => true, '--agencies' => $this->ids])->expectsOutputToContain('Nothing to do')->assertSuccessful();
    expect(($this->everything)())->toBe($after);
});
