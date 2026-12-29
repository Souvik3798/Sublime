<?php

use App\Filament\Pages\WebsiteUpdate as WebsiteUpdatePage;
use App\Filament\Owner\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\AddonResource\Pages\ListAddons;
use App\Filament\Resources\HotelResource\Pages\EditHotel;
use App\Filament\Resources\HotelResource\Pages\ListHotels;
use App\Models\Addon;
use App\Models\destination;
use App\Models\Hotel;
use App\Models\HotelCategory;
use App\Models\User;
use App\Models\WebsiteUpdate;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->agency = User::factory()->create(['is_admin' => false]);
    $this->owner = User::factory()->create(['is_admin' => true]);
});

it('shows and saves the destination of a hotel', function () {
    $this->actingAs($this->agency);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    [$from, $to] = collect(['Port Blair', 'Havelock'])->map(fn ($title) => destination::create(['Title' => $title, 'user_id' => $this->agency->id]));
    $hotel = Hotel::create(['hotelName' => 'Sea Shell', 'destination_id' => $from->id, 'user_id' => $this->agency->id,
        'hotel_category_id' => HotelCategory::create(['category' => 'Deluxe', 'user_id' => $this->agency->id])->id]);

    Livewire::test(ListHotels::class)->assertSee('Port Blair');
    Livewire::test(EditHotel::class, ['record' => $hotel->id])->assertFormSet(['destination_id' => $from->id])
        ->fillForm(['destination_id' => $to->id])->call('save')->assertHasNoFormErrors();
    expect($hotel->refresh()->destination_id)->toBe($to->id);
});

it('hides the tools that are not ready', function () {
    $this->actingAs($this->agency)->get('/admin')->assertOk()
        ->assertDontSee('admin/call')->assertDontSee('whatsapp')->assertDontSee('napkin')->assertSee('admin/stock-images')->assertSee('admin/website-update');
    $this->get('/admin/call')->assertForbidden();
    $this->get('/admin/whatsapp-automation')->assertForbidden();
});

it('sends a website request', function () {
    $this->actingAs($this->agency);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(WebsiteUpdatePage::class)->set('url', 'nonsense')->call('submit')->assertHasErrors(['url', 'query'])
        ->set('url', 'https://example.com')->set('query', 'New phone number')->call('submit')->assertHasNoErrors();
    expect(WebsiteUpdate::sole()->only('url', 'query', 'user_id'))
        ->toEqual(['url' => 'https://example.com', 'query' => 'New phone number', 'user_id' => $this->agency->id]);
});

it('lets only the owner filter by agency and protects the owner account', function () {
    $mine = Addon::create(['name' => 'A', 'price' => 1, 'user_id' => $this->owner->id]);
    $theirs = Addon::create(['name' => 'B', 'price' => 1, 'user_id' => $this->agency->id]);
    $this->actingAs($this->owner);
    Filament::setCurrentPanel(Filament::getPanel('owner'));

    Livewire::test(ListAddons::class)->filterTable('user_id', $this->agency->id)
        ->assertCanSeeTableRecords([$theirs])->assertCanNotSeeTableRecords([$mine]);
    Livewire::test(EditUser::class, ['record' => $this->owner->id])->assertActionHidden('delete');
    Livewire::test(EditUser::class, ['record' => $this->agency->id])->assertActionVisible('delete');
});

it('has one login and sends the old home address to it', function () {
    $this->get('/home/login')->assertRedirect('/admin');
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/owner/users')->assertRedirect('/admin/login');
    $this->get('/admin/login')->assertOk()->assertSee('Tour Craft');

    Livewire::test(\Filament\Pages\Auth\Login::class)
        ->fillForm(['email' => $this->owner->email, 'password' => 'password'])->call('authenticate')->assertRedirect('/owner/users');
    $this->get('/owner/users')->assertOk();
});
