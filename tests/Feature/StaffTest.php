<?php

use App\Filament\Agency\Resources\StaffResource\Pages\CreateStaff;
use App\Filament\Agency\Resources\StaffResource\Pages\EditStaff;
use App\Filament\Agency\Resources\StaffResource\Pages\ListStaff;
use App\Filament\Owner\Resources\UserResource\Pages\ListUsers;
use App\Filament\Resources\AddonResource\Pages\CreateAddon;
use App\Filament\Resources\AddonResource\Pages\EditAddon;
use App\Filament\Resources\AddonResource\Pages\ListAddons;
use App\Filament\Resources\CustomPackageResource\Pages\CreateCustomPackage;
use App\Models\Addon;
use App\Models\Cab;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
    [$this->agency, $this->other] = User::factory(2)->create(['is_admin' => false]);
    $this->staff = User::factory()->create(['agency_id' => $this->agency->id, 'is_admin' => false]);
    [$this->ours, $this->theirs, $this->starter] = collect([$this->agency, $this->other, $this->admin])
        ->map(fn ($user) => Addon::create(['name' => "Addon {$user->id}", 'price' => 1, 'user_id' => $user->id]))->all();
    $this->as = function (User $user, string $panel = 'admin') {
        $this->actingAs($user->fresh());
        Filament::setCurrentPanel(Filament::getPanel($panel));
    };
});

it('lets an agency add, change and remove its own staff logins', function () {
    ($this->as)($this->agency);
    Livewire::test(CreateStaff::class)
        ->fillForm(['name' => 'Ravi', 'email' => 'ravi@example.com', 'password' => 'Secret-pass-1'])
        ->set('data.is_admin', true)->set('data.agency_id', $this->other->id)
        ->call('create')->assertHasNoFormErrors();
    $ravi = User::firstWhere('email', 'ravi@example.com');
    expect($ravi->agency_id)->toBe($this->agency->id)->and($ravi->is_admin)->toBeFalse()->and(Hash::check('Secret-pass-1', $ravi->password))->toBeTrue();

    Livewire::test(EditStaff::class, ['record' => $ravi->id])->fillForm(['name' => 'Ravi K'])->call('save')->assertHasNoFormErrors();
    expect(Hash::check('Secret-pass-1', $ravi->fresh()->password))->toBeTrue()->and($ravi->fresh()->name)->toBe('Ravi K');
    Livewire::test(ListStaff::class)->assertCountTableRecords(2)->callTableAction('delete', $ravi);
    expect($ravi->fresh())->toBeNull();

    ($this->as)($this->other);
    Livewire::test(ListStaff::class)->assertCountTableRecords(0);
    $this->get("/admin/staff/{$this->staff->id}/edit")->assertNotFound();
});

it('gives staff the agency records but not its logins or the admin panel', function () {
    ($this->as)($this->staff);
    $this->get('/admin')->assertOk()->assertSee($this->agency->name)->assertDontSee('/admin/staff');
    foreach (['/admin/staff', '/admin/staff/create', "/admin/staff/{$this->staff->id}/edit"] as $url) {
        expect($this->get($url)->status())->toBeIn([403, 404]);
    }
    expect($this->get('/owner/users')->status())->not->toBe(200);

    Livewire::test(ListAddons::class)->assertCanSeeTableRecords([$this->ours])->assertCanNotSeeTableRecords([$this->theirs, $this->starter]);
    Livewire::test(CreateAddon::class)->fillForm(['name' => 'By staff', 'price' => 5])->call('create')->assertHasNoFormErrors();
    expect(Addon::firstWhere('name', 'By staff')->user_id)->toBe($this->agency->id);

    // The agency's plan counts for its staff.
    $this->agency->update(['plan_ends_on' => today()->subDays(3)]);
    ($this->as)($this->staff);
    $this->get('/admin/custom-packages/create')->assertForbidden();
});

it('keeps staff out of the admin\'s agency list and removes them with their agency', function () {
    ($this->as)($this->admin, 'owner');
    Livewire::test(ListUsers::class)->assertCanSeeTableRecords([$this->agency])->assertCanNotSeeTableRecords([$this->staff]);
    $this->agency->delete();
    expect($this->staff->fresh())->toBeNull();
});

it('never saves a record under another agency', function () {
    ($this->as)($this->agency);
    Livewire::test(CreateAddon::class)->fillForm(['name' => 'Planted', 'price' => 5])->set('data.user_id', $this->other->id)->call('create');
    expect(Addon::firstWhere('name', 'Planted')->user_id)->toBe($this->agency->id);
    Livewire::test(EditAddon::class, ['record' => $this->ours->id])->set('data.user_id', $this->other->id)->call('save');
    expect($this->ours->fresh()->user_id)->toBe($this->agency->id);

    // The admin can still work on an agency's record without taking it over.
    ($this->as)($this->admin, 'owner');
    Livewire::test(EditAddon::class, ['record' => $this->ours->id])->fillForm(['price' => 9])->call('save')->assertHasNoFormErrors();
    expect($this->ours->fresh()->only('user_id', 'price'))->toEqual(['user_id' => $this->agency->id, 'price' => 9]);
});

it('offers the starter set price lists to agencies that have it', function () {
    Cab::create(['Title' => 'Starter cab', 'price' => [], 'user_id' => $this->admin->id]);
    Cab::create(['Title' => 'Other cab', 'price' => [], 'user_id' => $this->other->id]);
    $options = fn () => Livewire::test(CreateCustomPackage::class)->instance()->form->getFlatFields(withHidden: true)['vehicle']->getOptions();

    ($this->as)($this->staff);
    expect($options())->toBe([]);
    $this->agency->update(['starter_set' => true]);
    ($this->as)($this->staff);
    expect(array_values($options()))->toBe(['Starter cab (starter set)']);
});
