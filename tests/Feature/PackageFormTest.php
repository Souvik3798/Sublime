<?php

use App\Filament\Resources\CustomPackageResource\Pages\CreateCustomPackage;
use App\Filament\Resources\CustomPackageResource\Pages\EditCustomPackage;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\PackageTemplate;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    [$this->agency, $this->other] = User::factory(2)->create(['is_admin' => false]);
    $this->actingAs($this->agency);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->person = ['customer' => 'Asha Rao', 'cid' => 'A', 'number' => '9876543210'];
    $this->trip = ['adults' => 2, 'childgreaterthan5' => 0, 'childlessthan5' => 0, 'dateofarrival' => '2027-01-10', 'dateofdeparture' => '2027-01-14'];
    $this->template = fn (User $user, int $days) => PackageTemplate::create(['name' => 'Classic', 'days' => $days, 'nights' => $days - 1,
        'inclusions' => ["By {$user->id}"], 'exclusions' => ['x'], 'user_id' => $user->id,
        'category_id' => Category::create(['name' => 'H', 'user_id' => $user->id])->id]);
});

it('adds a customer from the package form, and the dates fill the trip length', function () {
    Livewire::test(CreateCustomPackage::class)
        ->callFormComponentAction('cid', 'createOption', ['customer' => 'New Guest'] + $this->person + ['user_id' => $this->other->id])
        ->assertHasNoFormComponentActionErrors()
        ->assertSet('data.customers_id', Customers::sole()->id)
        ->set('data.dateofarrival', '2027-01-10')->set('data.dateofdeparture', '2027-01-14')
        ->assertSet('data.days', 5)->assertSet('data.nights', 4);

    expect(Customers::sole()->user_id)->toBe($this->agency->id);
});

it('refuses a trip that ends before it starts or has no adult', function () {
    Livewire::test(CreateCustomPackage::class)
        ->set('data.adults', 0)->set('data.dateofarrival', '2027-01-10')->set('data.dateofdeparture', '2027-01-01')
        ->goToNextWizardStep()->assertHasFormErrors(['adults', 'dateofdeparture']);
});

it('keeps the travel dates over the template length and uses only own templates', function () {
    ($this->template)($this->agency, 7);
    PackageTemplate::withoutEvents(fn () => ($this->template)($this->other, 9));
    Customers::create($this->person + ['user_id' => $this->agency->id]);

    Livewire::test(CreateCustomPackage::class)
        ->set('data.name', 'Classic')->assertSet('data.days', 7)->assertSet('data.inclusions', ["By {$this->agency->id}"])
        ->set('data.cid', 'A')->set('data.dateofarrival', '2027-01-10')->set('data.dateofdeparture', '2027-01-14')->assertSet('data.days', 5)
        ->set('data.name', '')->set('data.name', 'Classic')->assertSet('data.days', 5);
});

it('does not load another agency\'s customer', function () {
    Customers::withoutEvents(fn () => Customers::create($this->person + ['user_id' => $this->other->id]));

    Livewire::test(CreateCustomPackage::class)->set('data.cid', 'A')->assertSet('data.customers_id', null);
});

it('stops at the customer step until one is chosen', function () {
    Livewire::test(CreateCustomPackage::class)
        ->goToNextWizardStep()->assertHasFormErrors(['cid'])
        ->call('create')->assertHasFormErrors(['cid', 'name', 'category_id']);
});

it('shows the review and keeps saving available when editing', function () {
    $customer = Customers::create($this->person + ['user_id' => $this->agency->id]);
    $package = CustomPackage::create($this->trip + [
        'customers_id' => $customer->id, 'cid' => 'A', 'category_id' => ($this->template)($this->agency, 7)->category_id,
        'days' => 6, 'nights' => 5, 'name' => 'Escape', 'inclusions' => ['a'], 'exclusions' => ['b'], 'itinerary' => [], 'rooms' => null,
        'cruz' => [], 'vehicle' => [], 'luggage' => 0, 'place' => [], 'fee' => 0, 'price' => 0, 'margin' => 100, 'user_id' => $this->agency->id,
    ]);

    Livewire::test(EditCustomPackage::class, ['record' => $package->id])
        ->assertSee('Escape, 6 days / 5 nights')->assertSee('10 Jan 2027')->assertDontSee('Create package')
        ->fillForm(['voucher' => true])->call('save')->assertHasNoFormErrors();
    expect($package->refresh()->only('days', 'voucher', 'customers_id'))->toEqual(['days' => 6, 'voucher' => 1, 'customers_id' => $customer->id]);
});

it('keeps the saved customer when another agency has the same customer ID', function () {
    $saved = Customers::withoutEvents(fn () => Customers::create($this->person + ['user_id' => $this->other->id]));
    Customers::create(['number' => '9123456789'] + $this->person + ['user_id' => $this->agency->id]);
    $package = CustomPackage::withoutEvents(fn () => CustomPackage::create($this->trip + [
        'customers_id' => $saved->id, 'cid' => 'A', 'category_id' => ($this->template)($this->agency, 7)->category_id,
        'days' => 6, 'nights' => 5, 'name' => 'Escape', 'inclusions' => ['a'], 'exclusions' => ['b'], 'itinerary' => [], 'rooms' => null,
        'cruz' => [], 'vehicle' => [], 'luggage' => 0, 'place' => [], 'fee' => 0, 'price' => 0, 'margin' => 100, 'user_id' => $this->agency->id,
    ]));

    Livewire::test(EditCustomPackage::class, ['record' => $package->id])
        ->assertSet('data.number', '9876543210')->call('save')->assertHasNoFormErrors();
    expect($package->refresh()->customers_id)->toBe($saved->id);
});

it('keeps one customer for many trips, each with its own dates and people', function () {
    $customer = Customers::create($this->person + ['user_id' => $this->agency->id]);
    $category = ($this->template)($this->agency, 7)->category_id;
    foreach ([['2027-01-10', '2027-01-14', 2], ['2027-08-01', '2027-08-04', 5]] as [$arrives, $leaves, $adults]) {
        Livewire::test(CreateCustomPackage::class)->set('data.cid', 'A')
            ->set('data.dateofarrival', $arrives)->set('data.dateofdeparture', $leaves)
            ->fillForm(['adults' => $adults, 'category_id' => $category, 'name' => 'Escape', 'inclusions' => ['a'], 'exclusions' => ['b'], 'margin' => 100, 'luggage' => 0])
            ->call('create')->assertHasNoFormErrors();
    }

    expect(Customers::count())->toBe(1)
        ->and($customer->custompackage()->orderBy('id')->get()->map(fn ($trip) => [$trip->dateofarrival->toDateString(), $trip->adults, $trip->nights])->all())
        ->toEqual([['2027-01-10', 2, 4], ['2027-08-01', 5, 3]]);
});

it('does not save the same customer twice, but allows a shared number', function () {
    Customers::create($this->person + ['user_id' => $this->agency->id]);
    $add = fn (string $name) => Livewire::test(CreateCustomPackage::class)
        ->callFormComponentAction('cid', 'createOption', ['customer' => $name, 'cid' => 'B', 'number' => '+91 98765 43210']);

    $add('Asha Rao')->assertHasFormComponentActionErrors(['number']);
    $add('Ravi Rao')->assertHasNoFormComponentActionErrors();
    expect(Customers::count())->toBe(2);
});

it('still saves an old trip with wrong dates, until the dates are changed', function () {
    $customer = Customers::create($this->person + ['user_id' => $this->agency->id]);
    $package = CustomPackage::create(['dateofdeparture' => '2026-12-01'] + $this->trip + [
        'customers_id' => $customer->id, 'cid' => 'A', 'category_id' => ($this->template)($this->agency, 7)->category_id,
        'days' => 6, 'nights' => 5, 'name' => 'Escape', 'inclusions' => ['a'], 'exclusions' => ['b'], 'itinerary' => [], 'rooms' => null,
        'cruz' => [], 'vehicle' => [], 'luggage' => 0, 'place' => [], 'fee' => 0, 'price' => 0, 'margin' => 100, 'user_id' => $this->agency->id,
    ]);

    Livewire::test(EditCustomPackage::class, ['record' => $package->id])
        ->set('data.dateofdeparture', '2026-12-02')->call('save')->assertHasFormErrors(['dateofdeparture'])
        ->set('data.dateofdeparture', '2026-12-01')->call('save')->assertHasNoFormErrors();
});

it('adds a category from the package form for an agency that has none', function () {
    $page = Livewire::test(CreateCustomPackage::class);
    foreach (['Honeymoon', 'Honeymoon '] as $name) {
        $page->callFormComponentAction('category_id', 'createOption', ['name' => $name])->assertHasNoFormComponentActionErrors();
    }

    expect(Category::sole()->user_id)->toBe($this->agency->id);
    $page->assertSet('data.category_id', Category::sole()->id);
});

it('gives each agency its own copy of the categories it borrowed', function () {
    $theirs = Category::withoutEvents(fn () => Category::create(['name' => 'Honeymoon ', 'user_id' => $this->other->id]));
    $customer = Customers::withoutEvents(fn () => Customers::create($this->person + ['user_id' => $this->other->id]));
    [$one, $two] = collect([1, 2])->map(fn () => CustomPackage::withoutEvents(fn () => CustomPackage::create($this->trip + [
        'customers_id' => $customer->id, 'cid' => 'A', 'category_id' => $theirs->id, 'days' => 6, 'nights' => 5, 'name' => 'Escape',
        'inclusions' => ['a'], 'exclusions' => ['b'], 'itinerary' => [], 'rooms' => null, 'cruz' => [], 'vehicle' => [], 'luggage' => 0,
        'place' => [], 'fee' => 0, 'price' => 0, 'margin' => 100, 'user_id' => $this->agency->id,
    ])))->all();

    $migration = require database_path('migrations/2026_12_29_170000_give_each_agency_its_own_categories_and_customers.php');
    $migration->up();
    $migration->up();

    $own = Category::where('user_id', $this->agency->id)->sole();
    expect($own->name)->toBe('Honeymoon')->and([$one->fresh()->category_id, $two->fresh()->category_id])->toBe([$own->id, $own->id]);
    $person = Customers::where('user_id', $this->agency->id)->sole();
    expect($person)->customer->toBe('Asha Rao')->and($one->fresh())->customers_id->toBe($person->id)->cid->toBe($person->cid);
    $theirs->delete();
    $customer->delete();
    expect(CustomPackage::count())->toBe(2);
});

it('cannot link a package to another agency\'s customer', function () {
    $theirs = Customers::withoutEvents(fn () => Customers::create($this->person + ['user_id' => $this->other->id]));

    (new CustomPackage(['customers_id' => $theirs->id]))->save();
})->throws(Symfony\Component\HttpKernel\Exception\HttpException::class);
