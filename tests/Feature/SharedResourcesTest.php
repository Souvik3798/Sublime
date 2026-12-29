<?php

use App\Filament\Resources\AddonResource\Pages\EditAddon;
use App\Filament\Resources\AddonResource\Pages\ListAddons;
use App\Filament\Resources\CustomPackageResource;
use App\Filament\Resources\CustomPackageResource\Pages\CreateCustomPackage;
use App\Models\Addon;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    [$this->agency, $this->other] = User::factory(2)->create(['is_admin' => false]);
    $this->owner = User::factory()->create(['is_admin' => true]);
    $this->mine = Addon::create(['name' => 'Mine', 'price' => 1, 'user_id' => $this->agency->id]);
    $this->theirs = Addon::create(['name' => 'Theirs', 'price' => 1, 'user_id' => $this->other->id]);
});

function openPanel(User $user, string $panel): void
{
    test()->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel($panel));
}

it('shows an agency only its own records', function () {
    openPanel($this->agency, 'admin');

    Livewire::test(ListAddons::class)
        ->assertCanSeeTableRecords([$this->mine])
        ->assertCanNotSeeTableRecords([$this->theirs])
        ->assertTableColumnHidden('user.name');
    $this->get("/admin/addons/{$this->theirs->id}/edit")->assertNotFound();
});

it('shows the owner every agency record with the agency name', function () {
    openPanel($this->owner, 'owner');

    Livewire::test(ListAddons::class)
        ->assertCanSeeTableRecords([$this->mine, $this->theirs])
        ->assertTableColumnVisible('user.name');
});

it('keeps an admin limited to their own records in the agency panel', function () {
    openPanel($this->owner, 'admin');

    Livewire::test(ListAddons::class)->assertCanNotSeeTableRecords([$this->mine, $this->theirs]);
});

it('keeps the owner panel closed to agencies', function () {
    $this->actingAs($this->agency)->get('/owner/addons')->assertRedirect('/admin');

    openPanel($this->agency, 'owner');
    Livewire::test(ListAddons::class)->assertCanNotSeeTableRecords([$this->theirs]);
});

it('leaves a record with its agency when the owner edits it', function () {
    openPanel($this->owner, 'owner');

    Livewire::test(EditAddon::class, ['record' => $this->mine->id])
        ->fillForm(['price' => 500])->call('save')->assertHasNoFormErrors();

    expect($this->mine->refresh()->only('price', 'user_id'))->toEqual(['price' => 500, 'user_id' => $this->agency->id]);
});

it('offers the right choices in the package form', function () {
    $options = function () {
        $form = Livewire::test(CreateCustomPackage::class)->set('data.addons', ['x' => []])->instance()->form;
        $repeater = collect($form->getFlatComponents(withHidden: true))->first(fn ($c) => method_exists($c, 'getName') && $c->getName() === 'addons');

        return collect($repeater->getChildComponentContainers())->first()->getFlatFields()['addon']->getOptions();
    };

    openPanel($this->agency, 'admin');
    expect(array_values($options()))->toBe(['Mine']);
    openPanel($this->owner, 'owner');
    expect(array_values($options()))->toBe(['Mine', 'Theirs']);
});

it('links to the panel being used', function () {
    openPanel($this->owner, 'owner');
    expect(CustomPackageResource::getUrl())->toEndWith('/owner/custom-packages');
    openPanel($this->agency, 'admin');
    expect(CustomPackageResource::getUrl())->toEndWith('/admin/custom-packages');
});
