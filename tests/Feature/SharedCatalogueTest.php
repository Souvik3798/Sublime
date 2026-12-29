<?php

use App\Filament\Resources\CustomPackageResource\Pages\CreateCustomPackage;
use App\Filament\Resources\DestinationResource;
use App\Filament\Resources\DestinationResource\Pages\CreateDestination;
use App\Filament\Resources\DestinationResource\Pages\EditDestination;
use App\Filament\Resources\DestinationResource\Pages\ListDestinations;
use App\Filament\Resources\HotelResource\Pages\CreateHotel;
use App\Filament\Resources\HotelResource\Pages\ListHotels;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\destination;
use App\Models\Hotel;
use App\Models\HotelCategory;
use App\Models\RoomCategory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    [$this->one, $this->two] = User::factory(2)->create(['is_admin' => false]);
    $this->admin = User::factory()->create(['is_admin' => true]);
    $this->as = function (User $user) {
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel($user->is_admin ? 'owner' : 'admin'));
    };
    $this->shared = fn (string $model, array $data) => $model::create($data + ['user_id' => $this->one->id, 'approved_at' => now()]);
    $this->room = fn (Hotel $hotel, User $user, int $cp) => RoomCategory::create(['category' => "Room {$cp}", 'hotel_id' => $hotel->id, 'cp' => $cp,
        'map' => $cp, 'ap' => $cp, 'user_id' => $user->id]);
    $this->package = function (User $user, array $rooms) {
        $customer = Customers::create(['customer' => 'G', 'cid' => uniqid(), 'number' => '9', 'adults' => 2, 'childgreaterthan5' => 0, 'childlessthan5' => 0,
            'dateofarrival' => '2027-01-01', 'dateofdeparture' => '2027-01-05', 'user_id' => $user->id]);

        return CustomPackage::create(['customers_id' => $customer->id, 'cid' => $customer->cid, 'days' => 5, 'nights' => 4, 'name' => 'E', 'inclusions' => [],
            'category_id' => Category::create(['name' => 'H', 'user_id' => $user->id])->id, 'exclusions' => [], 'cruz' => [], 'vehicle' => [], 'luggage' => 0,
            'itinerary' => [['days' => '1', 'destination' => 'Havelock']], 'rooms' => $rooms, 'place' => [], 'fee' => 0, 'price' => 0, 'margin' => 1, 'user_id' => $user->id]);
    };
});

it('never adds the same name twice', function () {
    ($this->as)($this->one);
    Livewire::test(CreateDestination::class)->fillForm(['Title' => 'Port Blair'])->call('create')->assertHasNoFormErrors();
    expect(destination::sole()->approved_at)->toBeNull();

    // Not visible to others yet, and a second agency entering it confirms it.
    ($this->as)($this->two);
    Livewire::test(ListDestinations::class)->assertCountTableRecords(0);
    Livewire::test(CreateDestination::class)->fillForm(['Title' => ' port-blair '])->call('create')->assertNotified('Already in the shared list');
    expect(destination::sole()->approved_at)->not->toBeNull()->and(destination::sole()->user_id)->toBe($this->one->id);
    Livewire::test(ListDestinations::class)->assertCountTableRecords(1);

    expect(fn () => destination::create(['Title' => 'PORT BLAIR', 'user_id' => $this->two->id]))->toThrow(Illuminate\Database\UniqueConstraintViolationException::class);
});

it('allows the same hotel name in another destination only', function () {
    $type = ($this->shared)(HotelCategory::class, ['category' => 'Deluxe']);
    [$a, $b] = [($this->shared)(destination::class, ['Title' => 'A']), ($this->shared)(destination::class, ['Title' => 'B'])];
    ($this->as)($this->two);
    foreach ([$a, $a, $b] as $place) {
        Livewire::test(CreateHotel::class)->fillForm(['hotelName' => 'Sea Shell', 'destination_id' => $place->id, 'hotel_category_id' => $type->id])
            ->call('create')->assertHasNoFormErrors();
    }
    expect(Hotel::count())->toBe(2);
});

it('lets only the admin change, approve and merge shared records', function () {
    $shared = ($this->shared)(destination::class, ['Title' => 'Havelock']);
    $pending = destination::create(['Title' => 'Neil', 'user_id' => $this->two->id]);

    ($this->as)($this->one);
    $this->get(DestinationResource::getUrl('edit', ['record' => $shared], panel: 'admin'))->assertForbidden();
    Livewire::test(ListDestinations::class)->assertCanNotSeeTableRecords([$pending])->assertTableActionHidden('merge', $shared);

    ($this->as)($this->admin);
    expect(DestinationResource::getNavigationBadge())->toBe('1');
    Livewire::test(ListDestinations::class)->callTableAction('approve', $pending)->assertHasNoTableActionErrors();
    expect($pending->refresh()->approved_at)->not->toBeNull();
    Livewire::test(EditDestination::class, ['record' => $pending->id])->fillForm(['Title' => 'havelock'])->call('save')->assertHasFormErrors(['Title']);
});

it('merges destinations, their hotels, prices and saved packages', function () {
    $type = ($this->shared)(HotelCategory::class, ['category' => 'Deluxe']);
    [$old, $new] = [($this->shared)(destination::class, ['Title' => 'Havelock']), ($this->shared)(destination::class, ['Title' => 'Swaraj Dweep'])];
    $hotel = fn ($name, $place) => ($this->shared)(Hotel::class, ['hotelName' => $name, 'destination_id' => $place->id, 'hotel_category_id' => $type->id]);
    [$same, $only, $kept] = [$hotel('Sea Shell', $old), $hotel('Coral', $old), $hotel('SeaShell', $new)];
    [$mine, $theirs] = [($this->room)($same, $this->one, 1000), ($this->room)($kept, $this->two, 2000)];
    $package = ($this->package)($this->one, [['location' => (string) $old->id, 'days' => '1', 'hotel_type' => (string) $type->id, 'hotel_name' => (string) $same->id,
        'room_type' => (string) $mine->id, 'price' => '1000', 'no_of_room' => '1']]);

    expect($old->delete())->toBeFalse();
    ($this->as)($this->admin);
    Livewire::test(ListDestinations::class)->callTableAction('merge', $old, ['target' => $new->id])->assertHasNoTableActionErrors();

    expect(destination::pluck('id')->all())->toBe([$new->id])
        ->and(Hotel::pluck('destination_id', 'id')->all())->toEqual([$only->id => $new->id, $kept->id => $new->id])
        ->and($mine->refresh()->only('hotel_id', 'cp', 'user_id'))->toEqual(['hotel_id' => $kept->id, 'cp' => 1000, 'user_id' => $this->one->id])
        ->and($package->refresh()->rooms[0])->toMatchArray(['location' => (string) $new->id, 'hotel_name' => (string) $kept->id, 'room_type' => (string) $mine->id, 'price' => '1000'])
        ->and($package->itinerary[0]['destination'])->toBe('Swaraj Dweep');
});

it('shows an agency only its own room prices on a shared hotel', function () {
    $hotel = ($this->shared)(Hotel::class, ['hotelName' => 'Sea Shell', 'destination_id' => ($this->shared)(destination::class, ['Title' => 'A'])->id,
        'hotel_category_id' => ($this->shared)(HotelCategory::class, ['category' => 'Deluxe'])->id]);
    ($this->room)($hotel, $this->one, 1111);
    $other = ($this->room)($hotel, $this->two, 2222);
    ($this->as)($this->one);

    $page = Livewire::test(CreateCustomPackage::class)->set('data.rooms', ['x' => ['location' => (string) $hotel->destination_id,
        'hotel_type' => (string) $hotel->hotel_category_id, 'hotel_name' => (string) $hotel->id, 'room_type' => null, 'seasonal_rate' => false]])
        ->assertSee('Sea Shell')->assertSee('Room 1111')->assertDontSee('Room 2222');
    // Not by tampering with the form either.
    $page->set('data.user_id', $this->two->id)->assertDontSee('Room 2222')
        ->set('data.rooms.x.room_type', (string) $other->id)->set('data.rooms.x.meal_plan', 'cp')->assertSet('data.rooms.x.price', 0);
});

it('keeps shared hotels when the agency that added them is deleted', function () {
    $hotel = ($this->shared)(Hotel::class, ['hotelName' => 'Sea Shell', 'destination_id' => ($this->shared)(destination::class, ['Title' => 'A'])->id,
        'hotel_category_id' => ($this->shared)(HotelCategory::class, ['category' => 'Deluxe'])->id]);
    ($this->room)($hotel, $this->two, 2222);
    $this->one->delete();

    expect($hotel->refresh()->user_id)->toBeNull()->and(RoomCategory::count())->toBe(1);
    ($this->as)($this->admin);
    Livewire::test(ListHotels::class)->assertCanSeeTableRecords([$hotel]);
});
