<?php

use App\Filament\Pages\QuotationDesign;
use App\Filament\Resources\CustomPackageResource\Pages\EditCustomPackage;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\User;
use App\Support\CustomerPage;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->agency = User::factory()->create(['name' => 'Island Agency', 'is_admin' => false]);
    $customer = Customers::create(['customer' => 'Asha Rao', 'cid' => 'A', 'number' => '9876543210', 'user_id' => $this->agency->id]);
    $this->package = CustomPackage::create([
        'customers_id' => $customer->id, 'cid' => 'A', 'adults' => 2, 'childgreaterthan5' => 0, 'childlessthan5' => 0,
        'dateofarrival' => now()->addMonth(), 'dateofdeparture' => now()->addMonth()->addDays(4),
        'category_id' => Category::create(['name' => 'H', 'user_id' => $this->agency->id])->id,
        'days' => 5, 'nights' => 4, 'name' => 'Island Escape', 'inclusions' => ['ferry'], 'exclusions' => ['flights'],
        'itinerary' => [['days' => 1, 'name' => 'Arrival day']], 'rooms' => [], 'cruz' => [],
        'vehicle' => [], 'luggage' => 0, 'place' => [], 'fee' => 0, 'price' => 0, 'margin' => 0, 'user_id' => $this->agency->id,
    ]);
    $this->link = URL::signedRoute('CustomPackage.pdf.view', $this->package, absolute: false);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('shows everything in every design', function (string $design) {
    $this->package->update(['design' => $design]);

    $this->get($this->link)->assertOk()->assertViewHas('design', $design)
        ->assertSeeInOrder(['Asha Rao', 'Total', 'Accept quotation', 'Arrival day', 'Ferry', 'Flights', 'Print or save PDF']);
    expect(public_path("Images/designs/{$design}.webp"))->toBeFile();
})->with(array_keys(CustomerPage::DESIGNS));

it('uses the design of the package, then the default of the agency', function () {
    $this->get($this->link)->assertViewHas('design', 'letter');

    $this->actingAs($this->agency);
    Livewire::test(QuotationDesign::class)->call('choose', 'lagoon')->assertSee('Default');
    $this->get($this->link)->assertViewHas('design', 'lagoon');

    $this->package->update(['itinerary' => []]);
    Livewire::test(EditCustomPackage::class, ['record' => $this->package->id])
        ->fillForm(['design' => 'ticket'])->call('save')->assertHasNoFormErrors();
    $this->get($this->link)->assertViewHas('design', 'ticket');

    $this->package->update(['design' => 'removed-design']);
    $this->get($this->link)->assertViewHas('design', 'lagoon');
});

it('previews only the own packages and leaves the default to the main login', function () {
    $this->get('/designs/evening')->assertRedirect('/admin/login');
    $this->actingAs($this->agency)->get('/designs/evening')->assertOk()->assertViewHas('design', 'evening')->assertSee('Asha Rao');
    $this->get('/designs/nonsense')->assertNotFound();
    $this->get('/admin/quotation-design')->assertOk();
    Livewire::test(QuotationDesign::class)->call('choose', 'nonsense')->assertForbidden();

    $staff = User::factory()->create(['is_admin' => false]);
    $staff->forceFill(['agency_id' => $this->agency->id])->save();
    $this->actingAs($staff)->get('/designs/evening')->assertOk();
    $this->get('/admin/quotation-design')->assertForbidden();

    $this->actingAs(User::factory()->create(['is_admin' => false]))->get('/designs/evening')->assertNotFound();
});
