<?php

use App\Models\Cab;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\destination;
use App\Models\Entryfees;
use App\Models\Ferry;
use App\Models\Hotel;
use App\Models\HotelCategory;
use App\Models\HotelImage;
use App\Models\IternityTemplate;
use App\Models\RoomCategory;
use App\Models\User;
use App\Support\PackagePrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->storage = sys_get_temp_dir() . '/tourcraft-' . uniqid();
    File::makeDirectory("{$this->storage}/framework/views", 0700, true);
    app()->useStoragePath($this->storage);
    Storage::fake('public');
    config(['app.maintenance.driver' => 'cache', 'app.maintenance.store' => 'array']);
    $this->admin = User::factory()->create(['email' => 'admin@gmail.com', 'is_admin' => true]);

    // Saved on a certain day, as the original price lists were.
    $this->make = function (string $model, array $data, string $saved, ?int $id = null) {
        $record = $model::create($data + ['user_id' => $this->admin->id]);
        DB::table($record->getTable())->where('id', $record->id)->update(['updated_at' => $saved] + ($id ? ['id' => $id] : []));

        return $id ?? $record->id;
    };
    $sizes = fn (array $prices) => collect($prices)->map(fn ($price, $size) => ['vehicle_type' => (string) $size, 'price' => (string) $price])->values()->all();
    $this->oldCab = ($this->make)(Cab::class, ['Title' => 'Cellular Jail', 'price' => $sizes([7 => 500, 13 => 600, 26 => 1000])], '2024-08-05');
    $this->newCab = ($this->make)(Cab::class, ['Title' => 'cellular jail ', 'price' => $sizes([7 => 350])], '2024-11-09');
    ($this->make)(Cab::class, ['Title' => 'Cellular Jail 2', 'price' => $sizes([7 => 900])], '2024-11-09');

    $class = fn (string $route, string $class, int $price) => ['location' => $route, 'class' => $class, 'price' => (string) $price];
    $this->oldFerry = ($this->make)(Ferry::class, ['Title' => 'Makruzz', 'price' => [$class('PB-HL', 'Premium', 1775), $class('PB-HL', 'Royal', 3150)]], '2024-10-19');
    // Two prices for one class in the newest list: the older, clear one is used.
    $this->newFerry = ($this->make)(Ferry::class, ['Title' => 'Makruzz', 'price' => [$class('PB-HL', 'Premium', 1000), $class('PB-HL', 'Premium', 2000), $class('HL-NL', 'Premium', 1850)]], '2025-09-01');

    $place = destination::create(['Title' => 'Port Blair', 'user_id' => $this->admin->id, 'approved_at' => now()]);
    $type = HotelCategory::create(['category' => 'Deluxe', 'user_id' => $this->admin->id, 'approved_at' => now()]);
    foreach ([43 => 'Pearl Park Beach Resort & Spa', 91 => 'Pearl Park Beach Resort Private Limited', 92 => 'Pearl Park City'] as $id => $name) {
        Storage::disk('public')->put('uploads/Hotel/pearl.jpg', 'pearl');
        ($this->make)(Hotel::class, ['hotelName' => $name, 'destination_id' => $place->id, 'hotel_category_id' => $type->id, 'approved_at' => now()], '2024-11-09', $id);
        ($this->make)(HotelImage::class, ['hotel_id' => $id, 'images' => ['uploads/Hotel/pearl.jpg']], '2024-11-09');
    }
    $this->newRoom = ($this->make)(RoomCategory::class, ['hotel_id' => 43, 'category' => 'Deluxe', 'cp' => '6500', 'ap' => '0', 'map' => '8500', 'cp_seasonal' => '7000'], '2025-09-01');
    $this->oldRoom = ($this->make)(RoomCategory::class, ['hotel_id' => 43, 'category' => 'Deluxe', 'cp' => '5000', 'ap' => '8900', 'map' => '7200', 'map_seasonal' => '9000'], '2024-11-09');
    ($this->make)(RoomCategory::class, ['hotel_id' => 92, 'category' => 'Deluxe', 'cp' => '1', 'ap' => '1', 'map' => '1'], '2024-11-09');

    $day = fn (string $title, string $short, string $text, string $saved, ?int $id = null) => ($this->make)(IternityTemplate::class,
        ['Title' => $title, 'Description' => $short, 'Longdescription' => $text, 'locationCovered' => ['Port Blair']], $saved, $id);
    $day('Airport Drop', 'Departure', 'long text', '2025-04-30', 63);
    $day('Airport Drop', 'Departure', 'short text', '2024-11-09', 103);
    $day('Neil to Port Blair', 'Sunset', 'one', '2025-04-30');
    $day('Neil to Port Blair', 'Sunset at the beach', 'two', '2024-11-09');
    $this->fee = ($this->make)(Entryfees::class, ['place' => 'Baratang', 'fee' => 1300], '2026-10-28');
    ($this->make)(Entryfees::class, ['place' => 'Baratang', 'fee' => 1000], '2024-10-23');

    $customer = Customers::create(['customer' => 'Asha', 'number' => '9876543210', 'cid' => 'a', 'user_id' => $this->admin->id]);
    $this->package = CustomPackage::create(['customers_id' => $customer->id, 'cid' => 'a', 'user_id' => $this->admin->id, 'adults' => 2, 'days' => 2, 'nights' => 1, 'name' => 'Trip',
        'category_id' => Category::create(['name' => 'Group', 'user_id' => $this->admin->id])->id, 'inclusions' => [], 'exclusions' => [], 'itinerary' => [],
        'rooms' => [['location' => (string) $place->id, 'days' => '1', 'no_of_room' => 1, 'hotel_type' => (string) $type->id, 'hotel_name' => '43', 'room_type' => (string) $this->oldRoom, 'price' => 5000]],
        'cruz' => [['cruz' => (string) $this->oldFerry, 'source' => 'PB-HL', 'class' => 'Premium', 'price_adult' => 1775]],
        'vehicle' => [(string) $this->oldCab], 'price' => 500, 'luggage' => 0, 'place' => [], 'fee' => 0, 'margin' => 0]);

    $this->everything = fn () => collect(['users', 'cabs', 'ferries', 'entryfees', 'hotels', 'room_categories', 'hotel_images', 'iternity_templates', 'customers', 'custom_packages', 'deduplicated_records'])
        ->map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson())->all();
    $this->apply = function () {
        app()->maintenanceMode()->activate([]);

        return $this->artisan('tourcraft:consolidate-agencies', ['--deduplicate-admin' => true, '--apply' => true, '--packages' => 1, '--customers' => 1])
            ->expectsConfirmation('Merge the duplicates in Admin\'s lists?', 'yes');
    };
});

afterEach(function () {
    app()->maintenanceMode()->deactivate();
    File::deleteDirectory($this->storage);
});

it('changes nothing in a dry run', function () {
    $before = ($this->everything)();
    $this->artisan('tourcraft:consolidate-agencies', ['--deduplicate-admin' => true])->expectsOutputToContain("cabs #{$this->newCab} → #{$this->oldCab}")->assertSuccessful();
    expect(($this->everything)())->toBe($before);
});

it('keeps the newest price and every size, class and season only one record has', function () {
    ($this->apply)()->assertSuccessful();
    $room = RoomCategory::where('hotel_id', 43)->sole();

    expect(collect(Cab::find($this->oldCab)->price)->pluck('price', 'vehicle_type')->all())->toEqual(['7' => '350', '13' => '600', '26' => '1000'])
        ->and(Cab::count())->toBe(2)
        ->and(Ferry::sole()->id)->toBe($this->oldFerry)
        ->and(collect(Ferry::sole()->price)->map(fn ($rate) => implode(' ', $rate))->sort()->values()->all())->toBe(['HL-NL Premium 1850', 'PB-HL Premium 1775', 'PB-HL Royal 3150'])
        ->and($room)->id->toBe($this->newRoom)->cp->toBe('6500')->ap->toBe('8900')->map->toBe('8500')->cp_seasonal->toBe('7000')->map_seasonal->toBe('9000')
        ->and(Entryfees::sole())->id->toBe($this->fee)->fee->toEqual(1300);
});

it('merges the confirmed Pearl Park hotel and itinerary only', function () {
    ($this->apply)()->assertSuccessful();

    expect(Hotel::orderBy('id')->pluck('id')->all())->toBe([43, 92])
        ->and(HotelImage::orderBy('hotel_id')->pluck('hotel_id')->all())->toEqual([43, 92])
        ->and(IternityTemplate::where('Title', 'Airport Drop')->pluck('id')->all())->toBe([103])
        ->and(IternityTemplate::where('Title', 'Neil to Port Blair')->count())->toBe(2);
    Storage::disk('public')->assertExists('uploads/Hotel/pearl.jpg');
});

it('leaves a hotel alone when it is in use after all', function () {
    RoomCategory::create(['hotel_id' => 91, 'category' => 'Suite', 'cp' => '1', 'ap' => '1', 'map' => '1', 'user_id' => $this->admin->id]);
    ($this->apply)()->expectsOutputToContain('were not merged')->assertSuccessful();
    expect(Hotel::count())->toBe(3)->and(HotelImage::count())->toBe(3);
});

it('keeps the old quotation as it was and archives what was replaced', function () {
    $before = PackagePrice::calculate($this->package->fresh()->attributesToArray());
    ($this->apply)()->assertSuccessful();
    $after = $this->package->fresh();

    expect(PackagePrice::calculate($after->attributesToArray()))->toBe($before)
        ->and($after->vehicle)->toBe([(string) $this->oldCab])
        ->and($after->rooms[0])->toMatchArray(['room_type' => (string) $this->newRoom, 'price' => 5000])
        ->and($after->cruz[0])->toMatchArray(['cruz' => (string) $this->oldFerry, 'price_adult' => 1775])
        ->and($after->updated_at->toJson())->toBe($this->package->updated_at->toJson())
        ->and(DB::table('deduplicated_records')->where('source_table', 'cabs')->where('source_id', $this->oldCab)->first())
        ->discarded->toBe('{"7-seater":["500"]}')->original->toContain('1000')->record_id->toEqual($this->oldCab);
});

it('stops when the numbers are not what was expected, and undoes a failed check', function () {
    $before = ($this->everything)();
    $this->artisan('tourcraft:consolidate-agencies', ['--deduplicate-admin' => true, '--packages' => 88])->expectsOutputToContain('Expected 88 packages')->assertFailed();
    DB::statement('create trigger spoil after update of rooms on custom_packages begin update custom_packages set price = 1 where id = new.id; end');
    ($this->apply)()->expectsOutputToContain('Check failed')->assertFailed();
    expect(($this->everything)())->toBe($before);
});

it('backs up first and does nothing the second time', function () {
    ($this->apply)()->assertSuccessful();
    expect(file_get_contents(glob("{$this->storage}/app/backups/*/database.sql")[0]))->toContain('Private Limited');
    $after = ($this->everything)();
    ($this->apply)()->expectsOutputToContain('Nothing to do')->assertSuccessful();
    expect(($this->everything)())->toBe($after);
});
