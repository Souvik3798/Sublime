<?php

use App\Filament\Resources\CustomPackageResource\Pages\CreateCustomPackage;
use App\Filament\Resources\CustomPackageResource\Pages\EditCustomPackage;
use App\Models\Cab;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\Ferry;
use App\Models\User;
use App\Support\PackagePrice;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['is_admin' => false]);
    $this->actingAs($this->user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->customer = fn (string $cid, int $adults, int $children = 0, int $infants = 0) => Customers::create([
        'customer' => $cid, 'cid' => $cid, 'number' => '9', 'adults' => $adults, 'childgreaterthan5' => $children,
        'childlessthan5' => $infants, 'dateofarrival' => '2027-01-10', 'dateofdeparture' => '2027-01-14', 'user_id' => $this->user->id,
    ]);
    $this->cab = fn (array $prices) => Cab::create(['Title' => 'Cab', 'user_id' => $this->user->id, 'price' => collect($prices)
        ->map(fn ($price, $seats) => ['vehicle_type' => (string) $seats, 'price' => $price])->values()->all()])->id;
});

it('prices every part of a package', function () {
    $result = PackagePrice::calculate([
        'rooms' => [['price' => '4000', 'no_of_room' => '2', 'adult_mattress_price' => 500, 'extra_person_mattress' => 100,
            'child_with_mattress_price' => 200, 'surge_charges' => 300, 'gala_dinner_24_dec' => 50, 'gala_dinner_31_dec' => 50]],
        'price' => 2500, 'luggage' => 500,
        'cruz' => [['price_adult' => 1000, 'price_infant' => 100]],
        'fee' => 100,
        'addons' => [['price' => 1500]],
        'water_sports' => [['adult_price' => 1000, 'child_5_12_price' => 500, 'child_2_5_price' => 200, 'infant_price' => 50]],
        'margin' => 250,
    ], ($this->customer)('A', 2, 1, 1));

    expect($result['lines'])->toEqual(['Hotels' => 9200, 'Vehicles & luggage' => 3000, 'Cruise' => 3100, 'Entry fees' => 400,
        'Add-ons' => 1500, 'Water sports' => 2750, 'Margin' => 1000])
        ->and($result['total'])->toEqual(20950)
        ->and($result['payingPersons'])->toBe(3)
        ->and(round($result['perPerson'], 2))->toBe(6983.33);
});

it('copes with blank and half typed values', function () {
    expect(PackagePrice::calculate(['price' => '', 'fee' => '-', 'rooms' => null, 'addons' => [['price' => null]]], null)['total'])->toEqual(0);
});

it('picks the vehicle price for the group size', function (int $people, ?int $price) {
    $cab = ($this->cab)(['7' => 700, '13' => 1300, '17' => 1700, '26' => 2600]);

    expect(PackagePrice::vehicles([$cab], $people))->toEqual($price);
})->with([[2, 700], [7, 700], [8, 1300], [9, 1300], [10, 1300], [13, 1300], [14, 1700], [17, 1700], [18, 2600], [25, 2600], [26, null]]);

it('falls back to the 17 seater, and never quotes zero for a missing size', function () {
    expect(PackagePrice::vehicles([($this->cab)(['17' => 1700])], 12))->toEqual(1700)
        ->and(PackagePrice::vehicles([($this->cab)(['7' => 700])], 16))->toBeNull();
});

it('updates the total live while the form is filled', function () {
    ($this->customer)('A', 2);
    $page = Livewire::test(CreateCustomPackage::class)
        ->assertSee('Choose a customer')
        ->set('data.cid', 'A')->set('data.margin', 0)->assertSeeHtml('<strong>₹0</strong>')
        ->set('data.vehicle', [($this->cab)(['7' => 2500])])->assertSeeHtml('<strong>₹2,500</strong>')
        ->set('data.luggage', 500)->assertSeeHtml('<strong>₹3,000</strong>')
        ->set('data.addons', ['x' => ['price' => 1000]])->assertSeeHtml('<strong>₹4,000</strong>');

    $page->assertSeeHtml('<strong>₹2,000</strong>');
});

it('prices the vehicle again when the customer changes', function () {
    ($this->customer)('small', 3);
    ($this->customer)('large', 16);
    ($this->customer)('huge', 30);

    Livewire::test(CreateCustomPackage::class)
        ->set('data.cid', 'small')->set('data.vehicle', [($this->cab)(['7' => 2500, '17' => 6000])])->assertSet('data.price', 2500)
        ->set('data.cid', 'large')->assertSet('data.price', 6000)
        ->set('data.cid', 'huge')->assertSet('data.price', null)->assertNotified();
});

it('clears choices that no longer match', function () {
    $ferry = Ferry::create(['Title' => 'F', 'user_id' => $this->user->id, 'price' => [
        ['location' => 'PB-HL', 'class' => 'Premium', 'price' => 1200], ['location' => 'HL-NL', 'class' => 'Premium', 'price' => 900],
    ]]);

    Livewire::test(CreateCustomPackage::class)
        ->set('data.cruz', ['x' => ['price_infant' => 0]])
        ->set('data.cruz.x.cruz', $ferry->id)->set('data.cruz.x.source', 'PB-HL')->set('data.cruz.x.class', 'Premium')
        ->assertSet('data.cruz.x.price_adult', 1200)
        ->set('data.cruz.x.source', 'HL-NL')->assertSet('data.cruz.x.class', null)->assertSet('data.cruz.x.price_adult', null)
        ->set('data.rooms', ['r' => ['location' => null, 'hotel_type' => null, 'room_type' => 5]])
        ->set('data.rooms.r.hotel_name', 2)->assertSet('data.rooms.r.room_type', null);
});

it('saves without the optional sections and shows the same price when edited and in the document', function () {
    $customer = ($this->customer)('A', 2);
    $category = Category::create(['name' => 'Honeymoon', 'user_id' => $this->user->id]);

    Livewire::test(CreateCustomPackage::class)->set('data.cid', 'A')->fillForm([
        'category_id' => $category->id, 'name' => 'Escape', 'days' => 5, 'nights' => 4, 'inclusions' => ['a'], 'exclusions' => ['b'],
        'margin' => 500, 'luggage' => 7000,
    ])->call('create')->assertHasNoFormErrors();

    $package = CustomPackage::sole();
    expect($package->customers_id)->toBe($customer->id);
    Livewire::test(EditCustomPackage::class, ['record' => $package->id])
        ->assertSeeHtml('<strong>₹8,000</strong>')->assertSeeHtml('<strong>₹4,000</strong>');
    $this->get(URL::signedRoute('CustomPackage.pdf.view', $package, absolute: false))->assertOk()->assertViewHas('price', fn ($price) => $price['perPerson'] === 4000.0);
});

it('charges 8 or 9 people for the cheapest vehicles that fit them', function (array $prices, ?int $price) {
    expect(PackagePrice::vehicles([($this->cab)($prices)], 8))->toEqual($price);
})->with([
    'two 7-seaters are cheaper' => [['7' => 700, '13' => 1500], 1400],
    'only 7-seaters priced' => [['7' => 700], 1400],
    'a zero price is not a price' => [['7' => 700, '13' => 0], 1400],
    'only a bigger vehicle priced' => [['17' => 1700], 1700],
    'nothing suitable priced' => [['26' => 2600], null],
]);
