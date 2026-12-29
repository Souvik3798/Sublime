<?php

use App\Filament\Widgets\BalancesDue;
use App\Filament\Widgets\RecentQuotes;
use App\Filament\Widgets\TotalCustomPackage;
use App\Filament\Widgets\TripStats;
use App\Filament\Widgets\UpcomingArrivals;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\payment;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2027-01-10 06:00:00');
    [$this->agency, $this->other] = User::factory(2)->create(['is_admin' => false]);
    $this->owner = User::factory()->create(['is_admin' => true]);

    $this->trip = function (User $user, string $arrives, string $leaves) {
        $customer = Customers::create(['customer' => 'Guest', 'cid' => uniqid(), 'number' => '9', 'adults' => 2, 'childgreaterthan5' => 0,
            'childlessthan5' => 0, 'dateofarrival' => $arrives, 'dateofdeparture' => $leaves, 'user_id' => $user->id]);

        return CustomPackage::create(['customers_id' => $customer->id, 'cid' => $customer->cid, 'days' => 5, 'nights' => 4, 'name' => 'Escape',
            'category_id' => Category::firstOrCreate(['name' => 'H', 'user_id' => $user->id])->id, 'inclusions' => [], 'exclusions' => [],
            'itinerary' => [], 'rooms' => null, 'cruz' => [], 'vehicle' => [], 'luggage' => 0, 'place' => [], 'fee' => 0, 'price' => 1000,
            'margin' => 100, 'user_id' => $user->id]);
    };
    $this->pay = fn (CustomPackage $package, int $paid, string $date) => payment::create(['customers_id' => $package->customers_id,
        'custom_package' => $package->id, 'hotel_type' => '', 'total_amount' => 10000, 'amount_paid' => $paid, 'payment_date' => $date,
        'bank' => 'UPI', 'user_id' => $package->user_id]);
    $this->open = function (User $user, string $panel) {
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel($panel));
    };

    $this->past = ($this->trip)($this->agency, '2027-01-01', '2027-01-05');
    $this->now = ($this->trip)($this->agency, '2027-01-08', '2027-01-12');
    $this->later = ($this->trip)($this->agency, '2027-03-01', '2027-03-05');
    $this->soon = ($this->trip)($this->agency, '2027-01-16', '2027-01-20');
    $this->theirs = ($this->trip)($this->other, '2027-01-11', '2027-01-15');
});

it('lists upcoming arrivals in order, for the agency only', function () {
    ($this->open)($this->agency, 'admin');

    Livewire::test(UpcomingArrivals::class)
        ->assertCanSeeTableRecords([$this->soon, $this->later], inOrder: true)
        ->assertCanNotSeeTableRecords([$this->past, $this->now, $this->theirs]);
    foreach ([UpcomingArrivals::class, BalancesDue::class, RecentQuotes::class] as $widget) {
        Livewire::test($widget)->searchTable('nobody')->assertCountTableRecords(0);
    }
    Livewire::test(RecentQuotes::class)->assertCanNotSeeTableRecords([$this->theirs])->assertSee('₹1,200');
});

it('adds up instalments and drops packages that are fully paid', function () {
    ($this->pay)($this->soon, 9000, '2026-12-31');
    $latest = ($this->pay)($this->soon, 400, '2027-01-01');
    ($this->pay)($this->later, 10000, '2027-01-31');
    ($this->pay)($this->theirs, 1, '2027-01-02');
    ($this->open)($this->agency, 'admin');

    Livewire::test(BalancesDue::class)->assertCanSeeTableRecords([$latest])->assertCountTableRecords(1)->assertSee('₹600');
    Livewire::test(TripStats::class)
        ->assertSeeInOrder(['next 7 days', '1', 'Travelling now', '1', 'Balance due', '₹600', '1 part-paid package', 'Received this month', '₹10,400']);
});

it('shows the owner every agency', function () {
    ($this->open)($this->owner, 'owner');

    Livewire::test(UpcomingArrivals::class)->assertCanSeeTableRecords([$this->theirs, $this->soon])->assertTableColumnVisible('user.name');
});

it('opens the dashboard with the same look in every panel', function () {
    foreach (['admin' => $this->agency, 'owner' => $this->owner] as $panel => $user) {
        ($this->open)($user, $panel);
        $this->get("/{$panel}")->assertOk()->assertSee('Images/brand.png')->assertSeeLivewire(TripStats::class)
            ->assertSee(e($panel === 'admin' ? $user->name : 'Tour Craft'), false);
        Livewire::test(TotalCustomPackage::class)->assertOk();
    }
    ($this->open)($this->agency, 'admin');
    Livewire::test(RecentQuotes::class)->assertSee("/admin/custom-packages/{$this->soon->id}/edit");
});
