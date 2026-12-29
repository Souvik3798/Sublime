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
    $this->person = ['customer' => 'Asha Rao', 'cid' => 'A', 'number' => '9', 'adults' => 2, 'childgreaterthan5' => 0,
        'childlessthan5' => 0, 'dateofarrival' => '2027-01-10', 'dateofdeparture' => '2027-01-14'];
    $this->template = fn (User $user, int $days) => PackageTemplate::create(['name' => 'Classic', 'days' => $days, 'nights' => $days - 1,
        'inclusions' => ["By {$user->id}"], 'exclusions' => ['x'], 'user_id' => $user->id,
        'category_id' => Category::create(['name' => 'H', 'user_id' => $user->id])->id]);
});

it('adds a customer from the package form and fills the trip length', function () {
    Livewire::test(CreateCustomPackage::class)
        ->callFormComponentAction('cid', 'createOption', ['customer' => 'New Guest'] + $this->person + ['user_id' => $this->other->id])
        ->assertHasNoFormComponentActionErrors()
        ->assertSet('data.customers_id', Customers::sole()->id)
        ->assertSet('data.days', 5)->assertSet('data.nights', 4);

    expect(Customers::sole()->user_id)->toBe($this->agency->id);
});

it('refuses a customer who leaves before arriving', function () {
    Livewire::test(CreateCustomPackage::class)
        ->callFormComponentAction('cid', 'createOption', ['dateofdeparture' => '2027-01-01'] + $this->person)
        ->assertHasFormComponentActionErrors(['dateofdeparture']);
});

it('keeps the travel dates over the template length and uses only own templates', function () {
    ($this->template)($this->agency, 7);
    PackageTemplate::withoutEvents(fn () => ($this->template)($this->other, 9));
    Customers::create($this->person + ['user_id' => $this->agency->id]);

    Livewire::test(CreateCustomPackage::class)
        ->set('data.name', 'Classic')->assertSet('data.days', 7)->assertSet('data.inclusions', ["By {$this->agency->id}"])
        ->set('data.cid', 'A')->assertSet('data.days', 5)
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
    $package = CustomPackage::create([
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
    Customers::create(['adults' => 9] + $this->person + ['user_id' => $this->agency->id]);
    $package = CustomPackage::create([
        'customers_id' => $saved->id, 'cid' => 'A', 'category_id' => ($this->template)($this->agency, 7)->category_id,
        'days' => 6, 'nights' => 5, 'name' => 'Escape', 'inclusions' => ['a'], 'exclusions' => ['b'], 'itinerary' => [], 'rooms' => null,
        'cruz' => [], 'vehicle' => [], 'luggage' => 0, 'place' => [], 'fee' => 0, 'price' => 0, 'margin' => 100, 'user_id' => $this->agency->id,
    ]);

    Livewire::test(EditCustomPackage::class, ['record' => $package->id])
        ->assertSet('data.adults', 2)->call('save')->assertHasNoFormErrors();
    expect($package->refresh()->customers_id)->toBe($saved->id);
});
