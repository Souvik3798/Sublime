<?php

use App\Filament\Resources\CustomPackageResource;
use App\Filament\Resources\CustomPackageResource\Pages\EditCustomPackage;
use App\Filament\Resources\CustomPackageResource\Pages\ListCustomPackages;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\Refund;
use App\Models\User;
use App\Notifications\QuotationAccepted;
use App\Support\PackagePrice;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->agency = User::factory()->create(['name' => 'Island Agency', 'phone' => '9000000001', 'is_admin' => false]);
    Refund::create(['point' => 'No refund after arrival', 'user_id' => $this->agency->id]);
    $customer = Customers::create(['customer' => 'Asha Rao', 'cid' => 'A', 'number' => '9', 'adults' => 2, 'childgreaterthan5' => 0,
        'childlessthan5' => 0, 'dateofarrival' => '2027-01-10', 'dateofdeparture' => '2027-01-14', 'user_id' => $this->agency->id]);
    [$this->package, $this->other] = collect(['One', 'Two'])->map(fn ($name) => CustomPackage::create([
        'customers_id' => $customer->id, 'cid' => 'A', 'category_id' => Category::create(['name' => 'H', 'user_id' => $this->agency->id])->id,
        'days' => 5, 'nights' => 4, 'name' => $name, 'inclusions' => [], 'exclusions' => [], 'itinerary' => [], 'rooms' => [], 'cruz' => [],
        'vehicle' => [], 'luggage' => 0, 'place' => [], 'fee' => 0, 'price' => 0, 'margin' => 0, 'user_id' => $this->agency->id,
    ]))->all();
    $this->link = URL::signedRoute('CustomPackage.pdf.view', $this->package, absolute: false);
});

it('opens for a customer without login, with the agency details', function () {
    $this->get($this->link)->assertOk()
        ->assertSee('Asha Rao')->assertSee('Island Agency')->assertSee('9000000001')->assertSee('No refund after arrival');
    $this->get($this->link . '&fbclid=abc')->assertOk();
});

it('refuses guessed, altered or reused links', function () {
    $this->get("/{$this->package->id}/view")->assertForbidden()->assertDontSee('Asha Rao');
    $this->get(str_replace("/{$this->package->id}/", "/{$this->other->id}/", $this->link))->assertForbidden();
    $this->get($this->link . 'x')->assertForbidden();
});

it('gives the agency the working link', function () {
    $this->actingAs($this->agency);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(ListCustomPackages::class)->assertTableActionHasUrl('View Doc', $this->link, $this->package);
});

it('opens WhatsApp with the customer number and working link', function (string $number, string $expected) {
    $this->package->customers->update(['number' => $number]);
    $url = CustomPackageResource::whatsAppUrl($this->package->fresh());
    parse_str(parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith("https://wa.me/{$expected}?text=")
        ->and($query['text'])->toContain('Asha Rao')->toContain('Island Agency')->toContain(url($this->link));
    preg_match('/https?:\S+/', $query['text'], $link);
    $this->get($link[0])->assertOk();

    $this->actingAs($this->agency);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Livewire::test(ListCustomPackages::class)->assertTableActionHasUrl('whatsapp', $url, $this->package);
    Livewire::test(EditCustomPackage::class, ['record' => $this->package->id])->assertActionHasUrl('whatsapp', $url);
})->with([
    'plain' => ['9876543210 ', '919876543210'],
    'leading zero' => ['09876543210', '919876543210'],
    'with country code' => ['+91 98765 43210', '919876543210'],
    'foreign' => ['+65 9123 4567', '6591234567'],
    'two numbers' => ['9876543210, 9876543211', '919876543210'],
    'too short' => ['987654321', ''],
]);

it('shows section prices that add up to the total, without the margin', function () {
    $this->package->update(['price' => 1000, 'fee' => 333, 'margin' => 500, 'price_display' => 'sections']);
    $price = PackagePrice::calculate($this->package->fresh()->attributesToArray(), $this->package->customers);
    $sections = PackagePrice::sellingSections($price);

    expect(array_sum($sections))->toBe((int) round($price['total']))
        ->and(array_keys($sections))->toBe(['Cabs and transfers', 'Entry tickets']);
    $this->get($this->link)->assertSee('₹2,666')->assertSee('₹1,333 per person')->assertSee('Cabs and transfers')->assertDontSee('Margin');

    $this->package->update(['price_display' => 'total']);
    $this->get($this->link)->assertSee('₹2,666')->assertDontSee('Entry tickets');
});

it('cleans up typed bullets and blank policy points', function () {
    foreach (['• Carry an ID', ' '] as $point) {
        Refund::create(['point' => $point, 'user_id' => $this->agency->id]);
    }
    $this->get($this->link)->assertSee('<li>Carry an ID</li>', false)->assertDontSee('<li></li>', false);
});

it('drops unsafe code from the day text and shows only the agency\'s own highlights', function () {
    $this->package->update(['itinerary' => [['days' => 1, 'name' => 'Arrival', 'longdescription' => '<p>Welcome</p><script>steal()</script><img src=x onerror="steal()">']]]);
    $this->get($this->link)->assertSee('Welcome')->assertDontSee('steal()', false)->assertDontSee('Since 2002');

    $this->agency->update(['highlights' => ['Since 2002']]);
    $this->get($this->link)->assertSee('Since 2002');
});

it('lets the customer accept the quotation and tells the agency once', function () {
    Notification::fake();
    $this->travelTo('2027-01-01');
    $this->package->update(['price' => 1000]);
    $this->package->customers->update(['number' => '9876543210']);
    $accept = URL::signedRoute('CustomPackage.accept', $this->package, absolute: false);
    $this->get($this->link)->assertSee('Accept quotation')->assertSee(e($accept), false)->assertDontSee('Book on WhatsApp');

    $this->post("/{$this->package->id}/accept", ['name' => 'Asha', 'total' => 1000])->assertForbidden();
    foreach (['', '9876543211', '43210'] as $wrong) {
        $this->post($accept, ['number' => $wrong, 'name' => 'Asha', 'total' => 1000])->assertSessionHasErrors('number');
    }
    $this->followingRedirects()->post($accept, ['number' => '9876543211', 'total' => 1000])
        ->assertSee('not the number this package was made for')->assertDontSee('9876543210');
    $this->followingRedirects()->post($accept, ['number' => '9876543210', 'total' => 900])->assertSee('The price changed');
    expect($this->package->fresh()->accepted_at)->toBeNull();

    foreach ([1, 2] as $tap) {
        $this->followingRedirects()->post($accept, ['number' => '+91 98765 43210', 'name' => 'Asha <b>', 'total' => 1000])
            ->assertSee('You accepted this quotation')->assertSee('Asha <b>')->assertDontSee('Accept quotation');
    }
    expect($this->package->fresh())->bookingStatus()->toBe('Accepted by customer')->accepted_total->toEqual(1000);
    Notification::assertSentToTimes($this->agency, QuotationAccepted::class, 1);
    expect((string) (new QuotationAccepted($this->package->fresh()))->toMail($this->agency)->render())
        ->toContain("quotation no. {$this->package->id}")->toContain("/admin/custom-packages/{$this->package->id}/edit");

    // A new price needs a new yes.
    $this->package->fresh()->update(['price' => 1200]);
    $this->get($this->link)->assertSee('Accept quotation');

    $this->actingAs($this->agency);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->post($accept, ['name' => 'Agency', 'total' => 1200])->assertForbidden();
    Livewire::test(ListCustomPackages::class)
        ->filterTable('booking', 'accepted')->assertCanSeeTableRecords([$this->package])->assertCanNotSeeTableRecords([$this->other])
        ->removeTableFilters()->searchTable((string) $this->other->id)->assertCanSeeTableRecords([$this->other]);
});

it('stops taking confirmations for lost, booked or past trips', function (array $change, string $today, string $reason) {
    $this->travelTo($today);
    $this->package->forceFill($change)->save();
    $this->get($this->link)->assertOk()->assertSee($reason)->assertDontSee('Accept quotation')->assertDontSee('under Customers')->assertDontSee('Reopen quote');
    $this->post(URL::signedRoute('CustomPackage.accept', $this->package, absolute: false), ['name' => 'Asha', 'total' => 0])->assertRedirect();
    expect($this->package->fresh()->accepted_at)->toBeNull();
})->with([
    'lost' => [['lost_at' => '2027-01-01'], '2027-01-02', 'This quotation is closed'],
    'booked' => [['voucher' => true], '2027-01-02', 'Booking confirmed'],
    'past' => [[], '2027-01-11', 'The travel dates have passed'],
]);

it('knows the customer by any usual way of writing their number', function (string $saved, string $typed, bool $same) {
    expect((new Customers(['number' => $saved]))->hasNumber($typed))->toBe($same);
})->with([
    ['9876543210 ', '098765-43210', true],
    ['+919876543210', '9876543210', true],
    ['9876543210, 9123456789', '9123456789', true],
    ['+65 9123 4567', '91234567', true],
    ['9876543210', '9876543219', false],
    ['987654321', '987654321', false],
    ['', '', false],
]);

it('uses the customer name when none is written, and explains an incomplete saved number', function () {
    Notification::fake();
    $this->travelTo('2027-01-01');
    $this->get($this->link)->assertSee('please contact Island Agency')->assertDontSee('Accept quotation');

    $this->package->customers->update(['number' => '9876543210']);
    $this->post(URL::signedRoute('CustomPackage.accept', $this->package, absolute: false), ['number' => '9876543210', 'total' => 0]);
    expect($this->package->fresh()->accepted_by)->toBe('Asha Rao');
});

it('tells the agency how to open a past or lost quotation again', function () {
    $this->travelTo('2027-01-11');
    $this->actingAs($this->agency)->get($this->link)->assertSee('Correct it under Customers');
    $this->package->forceFill(['lost_at' => now()])->save();
    $this->get($this->link)->assertSee('Reopen quote');
});
