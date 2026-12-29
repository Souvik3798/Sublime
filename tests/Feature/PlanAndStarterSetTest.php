<?php

use App\Filament\Owner\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\CustomPackageResource\Pages\CreateCustomPackage;
use App\Filament\Resources\CustomPackageResource\Pages\EditCustomPackage;
use App\Filament\Resources\CustomPackageResource\Pages\ListCustomPackages;
use App\Filament\Widgets\UpcomingArrivals;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\destination;
use App\Models\Hotel;
use App\Models\HotelCategory;
use App\Models\HotelImage;
use App\Models\PackageTemplate;
use App\Models\RoomCategory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
    $this->agency = User::factory()->create(['is_admin' => false]);
    $this->as = function (User $user) {
        $this->actingAs($user->fresh());
        Filament::setCurrentPanel(Filament::getPanel($user->is_admin ? 'owner' : 'admin'));
    };
    $by = ['user_id' => $this->admin->id];
    $shared = $by + ['approved_at' => now()];
    $this->hotel = Hotel::create(['hotelName' => 'Sea Shell', 'destination_id' => destination::create(['Title' => 'Havelock'] + $shared)->id,
        'hotel_category_id' => HotelCategory::create(['category' => 'Deluxe'] + $shared)->id] + $shared);
    $this->room = fn (User $user, string $name, int $cp) => RoomCategory::create(['category' => $name, 'hotel_id' => $this->hotel->id,
        'cp' => $cp, 'map' => $cp, 'ap' => $cp, 'user_id' => $user->id]);
    $this->starterRoom = ($this->room)($this->admin, 'Starter room', 3000);
    $this->template = PackageTemplate::create(['name' => 'Island escape', 'days' => 4, 'nights' => 3, 'inclusions' => ['Ferry'], 'exclusions' => ['Lunch'],
        'category_id' => Category::create(['name' => 'Honeymoon'] + $by)->id] + $by);
    $customer = Customers::create(['customer' => 'Asha', 'cid' => 'A', 'number' => '9876543210', 'user_id' => $this->agency->id]);
    $this->package = CustomPackage::create(['customers_id' => $customer->id, 'cid' => 'A', 'adults' => 2, 'childgreaterthan5' => 0, 'childlessthan5' => 0,
        'dateofarrival' => now()->addDays(5), 'dateofdeparture' => now()->addDays(8), 'days' => 4, 'nights' => 3, 'name' => 'E', 'inclusions' => [], 'exclusions' => [],
        'category_id' => Category::create(['name' => 'Family', 'user_id' => $this->agency->id])->id, 'cruz' => [], 'vehicle' => [], 'luggage' => 0, 'itinerary' => [],
        'rooms' => [], 'place' => [], 'fee' => 0, 'price' => 0, 'margin' => 0, 'user_id' => $this->agency->id]);
    $this->link = URL::signedRoute('CustomPackage.pdf.view', $this->package, absolute: false);
    $this->form = fn () => Livewire::test(CreateCustomPackage::class)->set('data.rooms', ['x' => ['location' => (string) $this->hotel->destination_id,
        'hotel_type' => (string) $this->hotel->hotel_category_id, 'hotel_name' => (string) $this->hotel->id, 'room_type' => null, 'seasonal_rate' => false]]);
});

it('stops new packages once the plan has ended, and nothing else', function () {
    $create = fn () => $this->get('/admin/custom-packages/create');
    foreach ([null, today('Asia/Kolkata')] as $end) {
        $this->agency->update(['plan_ends_on' => $end]);
        ($this->as)($this->agency);
        $create()->assertOk();
    }
    $this->get('/admin')->assertSee('Your plan ends today');

    $this->agency->update(['plan_ends_on' => today('Asia/Kolkata')->subDay()]);
    ($this->as)($this->agency);
    $create()->assertForbidden();
    $this->get('/admin')->assertOk()->assertSee('Your plan ended on')->assertDontSee('New custom package');
    Livewire::test(ListCustomPackages::class)->assertTableActionHidden('replicate', $this->package)->assertTableActionVisible('whatsapp', $this->package);
    Livewire::test(EditCustomPackage::class, ['record' => $this->package->id])->call('saveAsNew', $this->package->id)->assertForbidden();
    expect(CustomPackage::count())->toBe(1);
    auth()->logout();
    $this->get($this->link)->assertOk();
});

it('gives the starter set only to agencies that have it', function () {
    ($this->as)($this->agency);
    ($this->form)()->assertDontSee('Starter room')->assertDontSee('Island escape');

    ($this->as)($this->admin);
    Livewire::test(EditUser::class, ['record' => $this->agency->id])->fillForm(['starter_set' => true])->call('save')->assertHasNoFormErrors();
    $own = Category::where(['name' => 'Honeymoon', 'user_id' => $this->agency->id])->sole();

    ($this->as)($this->agency);
    ($this->form)()->assertSee('Starter room')
        ->set('data.rooms.x.room_type', (string) $this->starterRoom->id)->set('data.rooms.x.meal_plan', 'cp')->assertSet('data.rooms.x.price', 3000)
        ->set('data.category_id', $own->id)->assertSee('Island escape')
        // The package must not hang on the admin's category: deleting that one would delete the package.
        ->set('data.name', 'Island escape')->assertSet('data.inclusions', ['Ferry'])->assertSet('data.category_id', $own->id);
    $this->get("/admin/room-categories/{$this->starterRoom->id}/edit")->assertNotFound();

    // Their own price for a hotel replaces the starter one.
    ($this->room)($this->agency, 'My room', 2500);
    ($this->form)()->assertSee('My room')->assertDontSee('Starter room');
});

it('shows starter photos to customers until the agency adds its own', function () {
    $room = ['hotel_name' => (string) $this->hotel->id];
    $photos = fn () => HotelImage::forRoom($this->package->fresh(), $room, null)?->images;
    HotelImage::create(['hotel_id' => $this->hotel->id, 'images' => ['starter.jpg'], 'user_id' => $this->admin->id]);
    expect($photos())->toBeNull();
    $this->agency->update(['starter_set' => true]);
    expect($photos())->toBe(['starter.jpg']);
    HotelImage::create(['hotel_id' => $this->hotel->id, 'images' => ['mine.jpg'], 'user_id' => $this->agency->id]);
    expect($photos())->toBe(['mine.jpg']);
});

it('records when the customer opens the link, not the agency or WhatsApp', function () {
    $before = $this->package->fresh()->updated_at;
    $this->get($this->link, ['User-Agent' => 'WhatsApp/2.23'])->assertOk();
    $this->actingAs($this->agency)->get($this->link)->assertOk();
    expect($this->package->fresh()->viewed_at)->toBeNull();
    auth()->logout();
    $this->travel(1)->hours();
    $this->get($this->link, ['User-Agent' => 'Mozilla/5.0'])->assertOk();
    expect($this->package->fresh())->viewed_at->not->toBeNull()->updated_at->toEqual($before);
});

it('marks a quote as lost and reopens it', function () {
    ($this->as)($this->agency);
    $list = fn () => Livewire::test(ListCustomPackages::class);
    $list()->callTableAction('lost', $this->package);
    expect($this->package->fresh()->bookingStatus())->toBe('Lost');
    $list()->filterTable('booking', 'lost')->assertCanSeeTableRecords([$this->package])
        ->filterTable('booking', 'open')->assertCanNotSeeTableRecords([$this->package]);
    Livewire::test(UpcomingArrivals::class)->assertCanNotSeeTableRecords([$this->package]);

    $list()->callTableAction('lost', $this->package->fresh());
    expect($this->package->fresh()->bookingStatus())->toBe('Not confirmed');
    $this->package->fresh()->forceFill(['lost_at' => now()])->save();
    $this->package->fresh()->update(['voucher' => true]);
    expect($this->package->fresh())->lost_at->toBeNull()->bookingStatus()->toBe('Confirmed');
});
