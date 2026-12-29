<?php

use App\Filament\Resources\AddonResource\Pages\CreateAddon;
use App\Filament\Resources\CategoryResource\Pages\CreateCategory;
use App\Filament\Resources\CustomPackageResource\Pages\CreateCustomPackage;
use App\Filament\Resources\RefundResource\Pages\CreateRefund;
use App\Filament\Resources\RoomCategoryResource\Pages\EditRoomCategory;
use App\Models\Category;
use App\Models\Customers;
use App\Models\destination;
use App\Models\Hotel;
use App\Models\HotelCategory;
use App\Models\Refund;
use App\Models\RoomCategory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->agency = User::factory()->create(['is_admin' => false]);
    $this->actingAs($this->agency);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('explains values the database cannot hold instead of failing', function () {
    Livewire::test(CreateCategory::class)->fillForm(['name' => str_repeat('a', 256)])->call('create')->assertHasFormErrors(['name']);
    foreach ([-1, 99999999999] as $price) {
        Livewire::test(CreateAddon::class)->fillForm(['name' => 'Cake', 'price' => $price])->call('create')->assertHasFormErrors(['price']);
    }
    Livewire::test(CreateAddon::class)->fillForm(['name' => 'Cake', 'price' => 500])->call('create')->assertHasNoFormErrors();
});

it('saves one policy point per line, without empty ones', function () {
    Livewire::test(CreateRefund::class)->call('create')->assertHasFormErrors(['point']);
    Livewire::test(CreateRefund::class)->fillForm(['point' => "One\n\n  \r\n" . str_repeat('b', 400)])->call('create')->assertHasNoFormErrors();
    expect(Refund::pluck('point')->all())->toBe(['One', str_repeat('b', 400)])
        ->and(Refund::first()->user_id)->toBe($this->agency->id);
});

it('lets a room type go without seasonal rates', function () {
    $hotel = Hotel::share(['hotelName' => 'Sea Shell', 'destination_id' => destination::share(['Title' => 'Havelock'])->id,
        'hotel_category_id' => HotelCategory::share(['category' => '3 Star'])->id]);
    $room = RoomCategory::create(['category' => 'Deluxe', 'hotel_id' => $hotel->id, 'cp' => '1500', 'map' => '2000', 'ap' => '2500', 'user_id' => $this->agency->id]);
    Livewire::test(EditRoomCategory::class, ['record' => $room->id])->call('save')->assertHasNoFormErrors()
        ->fillForm(['cp' => '1,500'])->call('save')->assertHasFormErrors(['cp']);

    $page = Livewire::test(CreateCustomPackage::class)->set('data.rooms', ['r' => ['location' => $hotel->destination_id, 'hotel_type' => $hotel->hotel_category_id,
        'hotel_name' => $hotel->id, 'room_type' => $room->id, 'seasonal_rate' => true, 'no_of_room' => '1']]);
    $page->set('data.rooms.r.meal_plan', 'map')->assertSet('data.rooms.r.price', '2000');
});

it('puts a package an admin makes in the customer\'s agency', function () {
    $customer = Customers::create(['customer' => 'Asha', 'cid' => 'A', 'number' => '9876543210', 'user_id' => $this->agency->id]);
    $category = Category::create(['name' => 'Family', 'user_id' => $this->agency->id]);
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    Filament::setCurrentPanel(Filament::getPanel('owner'));

    Livewire::test(CreateCustomPackage::class)->set('data.cid', 'A')
        ->assertSet('data.user_id', $this->agency->id)
        ->assertSet('data.customers_id', $customer->id)
        ->assertFormFieldExists('category_id', fn ($field) => array_keys($field->getOptions()) === [$category->id]);
});
