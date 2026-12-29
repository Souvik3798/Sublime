<?php

use App\Filament\Resources\PaymentResource\Pages\CreatePayment;
use App\Filament\Resources\PaymentResource\Pages\EditPayment;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\HotelCategory;
use App\Models\payment;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function agency(bool $admin = false): User
{
    return User::factory()->create(['is_admin' => $admin]);
}

function package(User $user, array $attributes = []): CustomPackage
{
    $customer = Customers::create([
        'customer' => 'Asha Rao', 'cid' => fake()->uuid(), 'number' => '9000000000',
        'user_id' => $user->id,
    ]);

    return CustomPackage::create($attributes + [
        'customers_id' => $customer->id, 'cid' => $customer->cid,
        'adults' => 2, 'childgreaterthan5' => 0, 'childlessthan5' => 0,
        'dateofarrival' => '2026-01-10', 'dateofdeparture' => '2026-01-14',
        'category_id' => Category::create(['name' => 'Honeymoon', 'user_id' => $user->id])->id,
        'days' => 5, 'nights' => 4, 'name' => 'Island Escape', 'inclusions' => [], 'exclusions' => [],
        'itinerary' => [], 'rooms' => [], 'cruz' => [], 'vehicle' => [], 'luggage' => 0, 'place' => [],
        'fee' => 0, 'price' => 0, 'margin' => 0, 'user_id' => $user->id,
    ]);
}

function pay(CustomPackage $package, int $paid, array $attributes = []): payment
{
    return payment::create($attributes + [
        'customers_id' => $package->customers_id, 'custom_package' => $package->id, 'hotel_type' => '',
        'total_amount' => 10000, 'amount_paid' => $paid, 'payment_date' => '2026-01-01',
        'bank' => 'UPI 123', 'user_id' => $package->user_id,
    ]);
}

it('shows the balance after all instalments so far', function () {
    $package = package($user = agency());
    pay($package, 4000);
    $second = pay($package, 2500);
    pay($package, 3500);

    $this->actingAs($user)->get(route('voucher.pdf.voucher', $second))
        ->assertOk()
        ->assertViewHas('paidToDate', 6500)
        ->assertViewHas('balance', 3500)
        ->assertSee('Asha Rao');
});

it('lists only the booked hotel category', function () {
    $package = package($user = agency(), ['rooms' => [
        ['days' => '1', 'hotel_type' => '1', 'meal_plan' => 'cp'],
        ['days' => '1', 'hotel_type' => '2', 'meal_plan' => 'map'],
    ]]);

    $this->actingAs($user)->get(route('voucher.pdf.voucher', pay($package, 1, ['hotel_type' => '2'])))
        ->assertOk()->assertSee('MAP')->assertDontSee('CP');
});

it('downloads a pdf', function () {
    $response = $this->actingAs($user = agency())->get(route('voucher.pdf.download', pay(package($user), 1)));

    expect($response->assertOk()->getContent())->toStartWith('%PDF');
});

it('keeps vouchers private to the agency and admins', function () {
    $payment = pay(package(agency()), 1);
    $url = route('voucher.pdf.voucher', $payment);

    $this->get($url)->assertRedirect('/admin/login');
    $this->actingAs($other = agency())->get($url)->assertForbidden();
    $this->get("/admin/payments/{$payment->id}/edit")->assertNotFound();
    // Pointing your own payment at another agency's package must not reveal it.
    $payment->update(['user_id' => $other->id]);
    $this->get($url)->assertForbidden();
    $this->actingAs(agency(admin: true))->get($url)->assertOk();
});

it('returns 404 when the package was deleted', function () {
    $payment = pay($package = package($user = agency()), 1);
    $package->delete();

    $this->actingAs($user)->get(route('voucher.pdf.voucher', $payment))->assertNotFound();
});

it('lets any agency record and edit a payment', function (bool $withRooms) {
    $this->actingAs($user = agency());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $type = HotelCategory::create(['category' => '3 Star', 'user_id' => $user->id]);
    $package = package($user, ['rooms' => $withRooms ? [['days' => '1', 'hotel_type' => (string) $type->id]] : null]);

    Livewire::test(CreatePayment::class)->fillForm([
        'customers_id' => $package->customers_id, 'custom_package' => $package->id,
        'hotel_type' => $withRooms ? $type->id : null,
        'total_amount' => 10000, 'amount_paid' => 4000, 'bank' => 'UPI', 'payment_date' => '2026-01-01',
    ])->call('create')->assertHasNoFormErrors();

    $payment = payment::sole();
    expect($payment->user_id)->toBe($user->id)
        ->and($payment->hotel_type)->toBe($withRooms ? (string) $type->id : '');

    Livewire::test(EditPayment::class, ['record' => $payment->id])
        ->fillForm(['amount_paid' => 5000])->call('save')->assertHasNoFormErrors();
    expect((int) $payment->refresh()->amount_paid)->toBe(5000);
})->with(['with rooms' => true, 'without rooms' => false]);

it('opens a package document with missing prices', function () {
    $package = package(agency(), [
        'rooms' => [['days' => '1', 'location' => 1, 'room_type' => 1, 'hotel_name' => 1, 'hotel_type' => 1, 'price' => 100, 'no_of_room' => '1']],
        'water_sports' => [['activity_name' => 'Scuba']],
    ]);

    $this->get(URL::signedRoute('CustomPackage.pdf.view', $package, absolute: false))->assertOk();
});

it('opens every list and create page', function (string $panel) {
    $this->actingAs(agency(admin: true));

    foreach (Filament::getPanel($panel)->getResources() as $resource) {
        foreach (array_intersect(['index', 'create'], array_keys($resource::getPages())) as $page) {
            if ($page === 'create' && ! $resource::canCreate()) {
                continue;
            }
            expect($this->get($resource::getUrl($page, panel: $panel))->status())->toBe(200, "$resource $page");
        }
    }
    foreach (array_filter(Filament::getPanel($panel)->getPages(), fn ($page) => $page::canAccess()) as $page) {
        expect($this->get($page::getUrl(panel: $panel))->status())->toBe(200, $page);
    }
})->with(['admin', 'owner']);
