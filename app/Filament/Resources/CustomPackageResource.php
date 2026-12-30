<?php


namespace App\Filament\Resources;

use App\Filament\Resources\CustomPackageResource\Pages;
use App\Models\Addon;
use App\Models\Cab;
use App\Models\Cabs;
use Illuminate\Support\Facades\DB;
use App\Models\Category;
use App\Models\Customers;
use App\Models\CustomPackage;
use App\Models\destination;
use App\Models\Entryfees;
use App\Models\Ferry;
use App\Models\Hotel;
use App\Models\HotelCategory;
use App\Models\IternityTemplate;
use App\Models\PackageTemplate;
use App\Models\RoomCategory;
use App\Models\User;
use App\Support\CustomerPage;
use App\Support\PackagePrice;
use App\Support\WhatsApp;
use Closure;
use Filament\Forms;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\View;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\ReplicateAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

class CustomPackageResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = CustomPackage::class;

    protected static ?string $navigationIcon = 'heroicon-o-gift';

    protected static ?string $navigationGroup = 'Bookings';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Custom packages';

    protected static ?string $modelLabel = 'custom package';

    protected static ?string $pluralModelLabel = 'custom packages';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'customers.customer'];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->columns(['default' => 1, 'lg' => 1, '2xl' => 4])
            ->schema([
                View::make('filament.forms.package-price'),
                Wizard::make([
                        Step::make('Customer')
                            ->icon('heroicon-o-user')
                            ->schema([
                                Hidden::make('customers_id'),

                                Hidden::make('user_id')
                                    ->default(auth()->user()?->agencyId()),
                                Select::make('cid')
                                    ->options(fn () => static::own(Customers::query())->latest('id')->get()
                                        ->mapWithKeys(fn (Customers $customer) => [$customer->cid => "{$customer->customer}, {$customer->number}"]))
                                    ->searchable()
                                    ->live()
                                    ->label('Customer')
                                    ->required()
                                    ->createOptionForm(fn (Form $form) => CustomerResource::form($form))
                                    ->createOptionModalHeading('New customer')
                                    ->createOptionUsing(fn (array $data) => Customers::create(['user_id' => auth()->user()?->agencyId()] + $data)->cid)
                                    ->afterStateUpdated(function (string $operation, $state, Forms\Set $set, Forms\Get $get) {
                                        if ($operation !== 'create' && $operation !== 'edit') {
                                            return;
                                        }
                                        $customer = static::own(Customers::query())->where('cid', $state)->first();
                                        self::populateCustomerData($customer, $set);
                                        // A package belongs to its customer's agency, also when an admin makes it.
                                        if ($customer && static::seesAllAgencies()) {
                                            $set('user_id', $customer->user_id);
                                            $set('category_id', null);
                                        }
                                    })
                                    // Customer IDs can repeat between agencies, so a saved package keeps its own linked customer.
                                    ->afterStateHydrated(fn (?CustomPackage $record, Forms\Set $set) => self::populateCustomerData($record?->customers, $set)),
                                TextInput::make('number')
                                    ->label('Mobile number')
                                    ->prefix('+91')
                                    ->disabled(),
                                TextInput::make('adults')
                                    ->label('Adults')
                                    ->required()
                                    ->integer()
                                    ->minValue(1)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Forms\Get $get, Set $set) => self::groupChanged($get, $set)),
                                TextInput::make('childgreaterthan5')
                                    ->label('Children (5–12 years)')
                                    ->required()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Forms\Get $get, Set $set) => self::groupChanged($get, $set)),
                                TextInput::make('childlessthan5')
                                    ->label('Children (2–5 years)')
                                    ->required()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->live(onBlur: true),
                                DatePicker::make('dateofarrival')
                                    ->label('Arrival date')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Forms\Get $get, Set $set) => self::datesChanged($get, $set)),
                                DatePicker::make('dateofdeparture')
                                    ->label('Departure date')
                                    ->required()
                                    // Some old trips were saved with wrong dates; they can still be edited until the dates are touched.
                                    ->rule(fn (Forms\Get $get, ?CustomPackage $record) => function ($attribute, $value, $fail) use ($get, $record) {
                                        $saved = [$record?->dateofarrival?->toDateString(), $record?->dateofdeparture?->toDateString()];
                                        $dates = array_map(fn ($date) => $date ? Carbon::parse($date)->toDateString() : null, [$get('dateofarrival'), $value]);
                                        if ($dates !== $saved && $dates[0] && $dates[1] < $dates[0]) {
                                            $fail('The departure date must be on or after the arrival date.');
                                        }
                                    })
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Forms\Get $get, Set $set) => self::datesChanged($get, $set)),
                            ])->columns(3),


                        Step::make('Package')
                            ->icon('heroicon-o-gift')
                            ->schema([
                                Select::make('category_id')
                                    ->label('Category')
                                    ->options(fn (Get $get) => Category::where('user_id', static::formAgency($get))->pluck('name', 'id'))
                                    ->live()
                                    ->createOptionForm([TextInput::make('name')->label('Category name')->required()->maxLength(255)])
                                    ->createOptionModalHeading('New category')
                                    ->createOptionUsing(fn (array $data, Get $get) => Category::firstOrCreate([
                                        'name' => trim($data['name']), 'user_id' => static::formAgency($get),
                                    ])->id)
                                    ->required(),
                                TextInput::make('name')
                                    ->label('Title')
                                    ->datalist(function (callable $get) {
                                        if (!$get('category_id')) {
                                            return;
                                        } else {
                                            // By name: the starter set's templates are in the admin's categories.
                                            return static::withStarterSet(PackageTemplate::query())
                                                ->whereHas('category', fn ($query) => $query->where('name', Category::find($get('category_id'))?->name))
                                                ->pluck('name')->unique();
                                        }
                                    })
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (string $operation, $state, Forms\Set $set, Forms\Get $get) {
                                        if ($operation !== 'create' && $operation !== 'edit') {
                                            return;
                                        }


                                        $packs = static::withStarterSet(PackageTemplate::query())->where('name', $state)->get();


                                        foreach ($packs as $pack) {
                                            $day = $pack->days;
                                            $night = $pack->nights;
                                            $inclusions = $pack->inclusions;
                                            $exclusions = $pack->exclusions;
                                            $catid = $pack->user_id === static::formAgency($get)
                                                    ? $pack->category_id
                                                    : Category::firstOrCreate(['name' => $pack->category->name, 'user_id' => static::formAgency($get)])->id;
                                        }

                                        if ($packs->count() > 0) {
                                            $set('inclusions', $inclusions);
                                            $set('exclusions', $exclusions);
                                            // The travel dates decide the length when they are known.
                                            if (self::tripNights($get) === null) {
                                                $set('days', $day);
                                                $set('nights', $night);
                                            }
                                            $set('category_id', $catid);
                                        }
                                    })
                                    ->required()
                                    ->autocomplete('off'),
                                TextInput::make('days')
                                    ->required()
                                    ->label('Days')
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(365),
                                TextInput::make('nights')
                                    ->required()
                                    ->label('Nights')
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(365),
                                TagsInput::make('inclusions')
                                    ->required(),
                                TagsInput::make('exclusions')
                                    ->required()
                                    ->hintColor('green'),
                                // FileUpload::make('image')
                                // ->disk('public')->directory('custom')
                                // ->image()
                            ])->columns(4),
                        Step::make('Itinerary')
                            ->icon('heroicon-o-map')
                            ->schema([
                                Repeater::make('itinerary')
                                    ->defaultItems(0)
                                    ->schema([
                                        Select::make('days')
                                            ->label('Day')
                                            ->required()
                                            ->options(['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9', '10' => '10', '11' => '11', '12' => '12', '13' => '13', '14' => '14', '15' => '15', '16' => '16', '17' => '17', '18' => '18', '19' => '19', '20' => '20']),
                                        Select::make('destination')
                                            ->label('Select Destinations')
                                            ->options(DestinationResource::own(destination::query())->pluck('Title', 'Title'))
                                            ->required(),
                                        TextInput::make('name')
                                            ->label('Title')
                                            ->datalist(static::withStarterSet(IternityTemplate::query())->pluck('Title')->unique())
                                            ->live()
                                            ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                                                if ($operation !== 'create' && $operation !== 'edit') {
                                                    return;
                                                }

                                                $packs = static::withStarterSet(IternityTemplate::query())->where('Title', $state)->get();

                                                foreach ($packs as $pack) {
                                                    $description = $pack->Description;
                                                    $longdescription = $pack->Longdescription;
                                                    $locations = $pack->locationCovered;
                                                }

                                                $s = ["<p>", "</p>", "<i>", "</i>"];
                                                if ($packs->count() > 0) {
                                                    $set('description', str_replace($s, "", $description));
                                                    $set('locations', $locations);
                                                    $set('longdescription', $longdescription);
                                                }
                                            })
                                            ->required(),
                                        Textarea::make('description')
                                            ->label('Short description')
                                            ->required(),
                                        TagsInput::make('locations')
                                            ->required(),
                                        RichEditor::make('longdescription')
                                            ->label('Detailed Description'),
                                        // DatePicker::make('date')
                                        //     ->label('Date')
                                    ])->columns(2)->addActionLabel('Add itinerary')
                            ]),
                        Step::make('Hotels')
                            ->icon('heroicon-o-building-office-2')
                            ->schema([
                                Repeater::make('rooms')
                                    ->defaultItems(0)
                                    ->schema([
                                        Section::make('Basic Details')
                                            ->schema([
                                                Fieldset::make('Location details')
                                                    ->schema([
                                                        Select::make('location')
                                                            ->label('Select Location')
                                                            ->required()
                                                            ->options(DestinationResource::own(destination::query())->pluck('Title', 'id'))

                                                            ->live()
                                                            ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                                                                if ($operation === 'create' || $operation === 'edit') {
                                                                    $set('hotel_type', null); // Reset hotel type
                                                                    $set('hotel_name', null); // Reset hotel name
                                                                    $set('room_type', null);
                                                                    $set('meal_plan', null);  // Reset meal plan
                                                                    $set('price', null);
                                                                }
                                                            }),
                                                        Select::make('days')
                                                            ->label('Day')
                                                            ->required()
                                                            ->options(['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9', '10' => '10', '11' => '11', '12' => '12', '13' => '13', '14' => '14', '15' => '15', '16' => '16', '17' => '17', '18' => '18', '19' => '19', '20' => '20']),
                                                        Select::make('no_of_room')
                                                            ->label('Select Number of Rooms')
                                                            ->live()
                                                            ->required()
                                                            ->options(['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9', '10' => '10', '11' => '11', '12' => '12', '13' => '13', '14' => '14', '15' => '15', '16' => '16', '17' => '17', '18' => '18', '19' => '19', '20' => '20']),
                                                    ])->columns(3),
                                                Fieldset::make('Hotel details')
                                                    ->schema([
                                                        Select::make('hotel_type')
                                                            ->label('Hotel Type')
                                                            ->required()
                                                            // ->options(HotelCategory::all()->pluck('category', 'id'))
                                                            ->options(function (callable $get) {
                                                                $locationId = $get('location');
                                                                if ($locationId) {
                                                                    $hotels = HotelResource::own(Hotel::query())->where('destination_id', $locationId)->get();
                                                                    $hotelCategoryIds = $hotels->pluck('hotel_category_id')->unique();
                                                                    return HotelCategory::whereIn('id', $hotelCategoryIds)->pluck('category', 'id');
                                                                }
                                                                return [];
                                                            })
                                                            ->live()
                                                            ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                                                                if ($operation === 'create' || $operation === 'edit') {
                                                                    $set('hotel_name', null); // Reset hotel name
                                                                    $set('room_type', null);
                                                                    $set('meal_plan', null);  // Reset meal plan
                                                                    $set('price', null);
                                                                }
                                                            }),

                                                        Select::make('hotel_name')
                                                            ->label('Hotel Name')
                                                            ->required()
                                                            ->options(function (callable $get) {
                                                                return HotelResource::own(Hotel::query())
                                                                    ->where('hotel_category_id', $get('hotel_type'))
                                                                    ->where('destination_id', $get('location'))
                                                                    ->pluck('hotelName', 'id');
                                                            })
                                                            ->live()
                                                            ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                                                                if ($operation === 'create' || $operation === 'edit') {
                                                                    $set('room_type', null);
                                                                    $set('meal_plan', null);  // Reset meal plan
                                                                    $set('price', null);
                                                                }
                                                            }),

                                                        Select::make('room_type')
                                                            ->label('Room Type')
                                                            ->required()
                                                            ->options(fn (Get $get, ?CustomPackage $record) => self::rooms($get, $record)
                                                                ->where('hotel_id', $get('hotel_name'))->pluck('category', 'id'))
                                                            ->helperText(fn (Get $get, ?CustomPackage $record) => $get('hotel_name')
                                                                && self::rooms($get, $record)->where('hotel_id', $get('hotel_name'))->doesntExist()
                                                                    ? 'You have no room prices for this hotel yet. Add them under Hotels → Room types.' : null)
                                                            ->live()
                                                            ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                                                                if ($operation === 'create' || $operation === 'edit') {
                                                                    $set('meal_plan', null);  // Reset meal plan
                                                                    $set('price', null);
                                                                }
                                                            }),

                                                        \Filament\Forms\Components\Toggle::make('seasonal_rate')
                                                            ->label('Use Seasonal Rates?')
                                                            ->default(false)
                                                            ->helperText('Enable to use seasonal rates for this room.')
                                                            ->reactive()
                                                            ->afterStateUpdated(function ($state, \Filament\Forms\Set $set) {
                                                                $set('meal_plan', null);
                                                                $set('price', null);
                                                            }),
                                                        Select::make('meal_plan')
                                                            ->label('Meal Plan')
                                                            ->required()
                                                            ->live()
                                                            ->reactive()
                                                            ->options(function (Get $get, ?CustomPackage $record) {
                                                                $roomtype = $get('room_type');
                                                                $seasonal = $get('seasonal_rate');
                                                                if ($roomtype) {
                                                                    $roomtype = self::rooms($get, $record)->find($roomtype);
                                                                    if ($roomtype) {
                                                                        if ($seasonal) {
                                                                            return [
                                                                                'cp' => 'CP - ₹.' . self::seasonalRate($roomtype, 'cp') . '/-',
                                                                                'map' => 'MAP - ₹.' . self::seasonalRate($roomtype, 'map') . '/-',
                                                                                'ap' => 'AP - ₹.' . self::seasonalRate($roomtype, 'ap') . '/-',
                                                                            ];
                                                                        } else {
                                                                            return [
                                                                                'cp' => 'CP - ₹.' . $roomtype->cp . '/-',
                                                                                'map' => 'MAP - ₹.' . $roomtype->map . '/-',
                                                                                'ap' => 'AP - ₹.' . $roomtype->ap . '/-',
                                                                            ];
                                                                        }
                                                                    }
                                                                }
                                                                return [];
                                                            })
                                                            ->afterStateUpdated(function (string $operation, $state, Forms\Set $set, Get $get, ?CustomPackage $record) {
                                                                if ($operation === 'create' || $operation === 'edit') {
                                                                    $roomtype = $get('room_type');
                                                                    $seasonal = $get('seasonal_rate');
                                                                    $mealPlan = $state;
                                                                    $price = 0;
                                                                    if ($roomtype) {
                                                                        $roomtype = self::rooms($get, $record)->find($roomtype);
                                                                        if ($roomtype) {
                                                                            if ($seasonal) {
                                                                                switch ($mealPlan) {
                                                                                    case 'cp': $price = self::seasonalRate($roomtype, 'cp'); break;
                                                                                    case 'map': $price = self::seasonalRate($roomtype, 'map'); break;
                                                                                    case 'ap': $price = self::seasonalRate($roomtype, 'ap'); break;
                                                                                }
                                                                            } else {
                                                                                switch ($mealPlan) {
                                                                                    case 'cp': $price = $roomtype->cp; break;
                                                                                    case 'map': $price = $roomtype->map; break;
                                                                                    case 'ap': $price = $roomtype->ap; break;
                                                                                }
                                                                            }
                                                                        }
                                                                    }
                                                                    $set('price', $price);
                                                                }
                                                            }),
                                                        TextInput::make('price')
                                                            ->label('Cost')
                                                            ->required()
                                                            ->numeric()
                                                            ->live(onBlur: true)
                                                            ->prefix('₹'),
                                                        // DatePicker::make('date')
                                                        //     ->label('Date'),
                                                    ])->columns(3),
                                            ]),
                                        Section::make('Extras')
                                            ->schema([
                                                Fieldset::make('Extra Mattress')
                                                    ->schema([
                                                        TextInput::make('adult_mattress_price')
                                                            ->label('Adult with Mattress')
                                                            ->default(0)
                                                            ->numeric()
                                                            ->live(onBlur: true)
                                                            ->prefix('₹'),

                                                        TextInput::make('child_with_mattress_price')
                                                            ->label('Child With Mattress')
                                                            ->default(0)
                                                            ->numeric()
                                                            ->live(onBlur: true)
                                                            ->prefix('₹'),

                                                        TextInput::make('extra_person_mattress')
                                                            ->label('Extra Person Mattress')
                                                            ->default(0)
                                                            ->numeric()
                                                            ->live(onBlur: true)
                                                            ->prefix('₹')
                                                    ])->columns(3),

                                                Fieldset::make('Additional Charges')
                                                    ->schema([
                                                        TextInput::make('surge_charges')
                                                            ->label('Peak Season Charges')
                                                            ->default(0)
                                                            ->numeric()
                                                            ->live(onBlur: true)
                                                            ->prefix('₹'),

                                                        TextInput::make('gala_dinner_24_dec')
                                                            ->label('Gala Dinner (24th Dec)')
                                                            ->default(0)
                                                            ->numeric()
                                                            ->live(onBlur: true)
                                                            ->prefix('₹'),

                                                        TextInput::make('gala_dinner_31_dec')
                                                            ->label('Gala Dinner (31st Dec)')
                                                            ->default(0)
                                                            ->numeric()
                                                            ->live(onBlur: true)
                                                            ->prefix('₹')
                                                    ])->columns(3),
                                            ])
                                    ]),
                            ]),
                        Step::make('Transport')
                            ->icon('heroicon-o-truck')
                            ->schema([
                                Section::make('Enter Entry Fee Details')
                                    ->schema([
                                        Fieldset::make('entry_fee')
                                            ->label('Entry Fee Details')
                                            ->schema([
                                                Select::make('place')
                                                    ->label('Choose the Place')
                                                    ->options(fn (?CustomPackage $record) => static::priceList(Entryfees::query(), 'place', $record->place ?? []))
                                                    ->multiple()
                                                    ->live()
                                                    ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                                                        if ($operation !== 'create' && $operation !== 'edit') {
                                                            return;
                                                        }
                                                        // dd($state);
                                                        if (empty($state)) {
                                                            $set('fee', 0);
                                                            return;
                                                        }

                                                        $totalPrice = 0;
                                                        foreach ($state as $place) {
                                                            $entryfees = Entryfees::where('id', $place)->get();

                                                            foreach ($entryfees as $entryfee) {
                                                                $totalPrice += $entryfee->fee;
                                                            }
                                                        }

                                                        $set('fee', $totalPrice);
                                                    }),
                                                TextInput::make('fee')
                                                    ->label('Price')
                                                    ->default(0)
                                                    ->numeric()
                                                    ->live(onBlur: true)
                                                    ->prefix('₹')
                                                    ->required(),
                                            ]),
                                    ])->columnSpan(['lg' => 4]),
                                Section::make('Enter Cruise Details')
                                    ->schema([


                                        Repeater::make('cruz')
                                            ->defaultItems(0)
                                            ->label('Cruise Details')
                                            ->schema([
                                                // Step 1: Select the ferry
                                                Select::make('cruz')
                                                    ->label('Cruise')
                                                    ->options(fn (?CustomPackage $record) => static::priceList(Ferry::query(), 'Title', array_column($record->cruz ?? [], 'cruz')))
                                                    ->live()
                                                    ->afterStateUpdated(function (Forms\Set $set) {
                                                        $set('source', null);
                                                        $set('class', null);
                                                        $set('price_adult', null);
                                                    }),

                                                // Step 2: Select the location
                                                Select::make('source')
                                                    ->label('Select Route')
                                                    ->options(fn (Forms\Get $get) => self::ferryPrices($get)->pluck('location', 'location'))
                                                    ->live()
                                                    ->afterStateUpdated(function (Forms\Set $set) {
                                                        $set('class', null);
                                                        $set('price_adult', null);
                                                    }),

                                                // Step 3: Select the class based on the location
                                                Select::make('class')
                                                    ->label('Select Class')
                                                    ->options(fn (Forms\Get $get) => self::ferryPrices($get)->where('location', $get('source'))->pluck('class', 'class'))
                                                    ->live()
                                                    ->afterStateUpdated(fn ($state, Forms\Get $get, Forms\Set $set) => $set(
                                                        'price_adult',
                                                        self::ferryPrices($get)->where('location', $get('source'))->where('class', $state)->last()['price'] ?? null,
                                                    )),

                                                // Step 4: Display the price for the selected class
                                                TextInput::make('price_adult')
                                                    ->label('Price for Adult')
                                                    ->numeric()
                                                    ->live(onBlur: true)
                                                    ->prefix('₹')
                                                    ->required(),

                                                // Optional: Price for infant if needed
                                                TextInput::make('price_infant')
                                                    ->label('Price for Infant')
                                                    ->numeric()
                                                    ->live(onBlur: true)
                                                    ->default(0)
                                                    ->prefix('₹')
                                                    ->required()
                                            ]),
                                    ])->columnSpan(['lg' => 2]),
                                Section::make('Enter Vehicle Details')
                                    ->schema([

                                        Select::make('vehicle')
                                            ->label('Vehicle Type')
                                            ->options(fn (?CustomPackage $record) => static::priceList(Cab::query(), 'Title', $record->vehicle ?? []))
                                            ->multiple()
                                            ->live()
                                            ->afterStateUpdated(fn (Forms\Get $get, Forms\Set $set) => self::updateVehiclePrice($get, $set)),

                                        TextInput::make('luggage')
                                            ->label('Luggage Price')
                                            ->default(0)
                                            ->numeric()
                                            ->live(onBlur: true)
                                            ->prefix('₹')
                                            ->required(),

                                        TextInput::make('price')
                                            ->label('Vehicle total')
                                            ->helperText('8–9 travellers are charged for one bigger vehicle or two 7-seaters, whichever costs less.')
                                            ->default(0)
                                            ->numeric()
                                            ->live(onBlur: true)
                                            ->prefix('₹')
                                            ->required(), // Disable the input to make it read-only

                                    ])->columnSpan(['lg' => 2]),
                            ])->columns(4),
                        Step::make('Extras')
                            ->icon('heroicon-o-sparkles')
                            ->schema([
                                Section::make('Enter Extras')
                                    ->schema([
                                        Repeater::make('addons')
                                            ->defaultItems(0)
                                            ->schema([
                                                Select::make('days')
                                                    ->label('Day')
                                                    ->options(['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9', '10' => '10', '11' => '11', '12' => '12', '13' => '13', '14' => '14', '15' => '15', '16' => '16', '17' => '17', '18' => '18', '19' => '19', '20' => '20']),
                                                Select::make('addon')
                                                    ->options(fn (?CustomPackage $record) => static::priceList(Addon::query(), 'name', array_column($record->addons ?? [], 'addon')))
                                                    ->live()
                                                    ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                                                        if ($operation !== 'create' && $operation !== 'edit') {
                                                            return;
                                                        }
                                                        $p = Addon::where('id', $state)->get();
                                                        foreach ($p as $p) {
                                                            $set('price', $p->price);
                                                        }
                                                    }),
                                                TextInput::make('price')
                                                    ->label('Price')
                                                    ->prefix('₹')
                                                    ->numeric()
                                                    ->live(onBlur: true),
                                                Select::make('source')
                                                    ->label('Location')
                                                    ->options(DestinationResource::own(destination::query())->pluck('Title', 'Title')),

                                                Textarea::make('notes')
                                                    ->label('Notes (if any)')
                                            ])->columns(3),
                                    ]),
                                Repeater::make('water_sports')
                                    ->label('Water sports')
                                    ->defaultItems(0)
                                    ->schema([
                                        Checkbox::make('manual')
                                            ->label('Custom')
                                            ->live(),

                                        Select::make('Day')
                                            ->label('Select Day')
                                            ->options(
                                                collect(range(1, 30)) // Adjust the range based on your requirement
                                                    ->mapWithKeys(fn($day) => ["Day {$day}" => "Day {$day}"])
                                                    ->toArray()
                                            )
                                            ->required()
                                            ->live(),


                                        TextInput::make('activity_name')
                                            ->label('Activity Name')
                                            ->required()
                                            ->datalist(function () {
                                                // Fetch activity names for the current user
                                                return static::withStarterSet(\App\Models\WaterSportsActivity::query())->pluck('name')->unique();
                                            })
                                            ->live()
                                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                                if (!$state) {
                                                    return;
                                                }

                                                // Fetch and populate data based on selected activity name
                                                $activity = static::withStarterSet(\App\Models\WaterSportsActivity::query())
                                                    ->where('name', $state)
                                                    ->get()->last();

                                                if ($activity) {
                                                    $set('description', $activity->description);
                                                    $set('adult_price', $activity->adult_price);
                                                    $set('child_5_12_price', $activity->child_5_12_price);
                                                    $set('child_2_5_price', $activity->child_2_5_price);
                                                    $set('infant_price', $activity->infant_price);
                                                }
                                            }),

                                        Textarea::make('description')
                                            ->label('Description')
                                            ->placeholder('Auto-filled or enter manually')
                                            ->readonly(fn(Forms\Get $get) => !$get('manual'))
                                            ->extraAttributes(fn(Forms\Get $get) => [
                                                'class' => $get('manual') ? '' : 'readonly-field', // Add a custom class
                                                'style' => $get('manual') ? '' : 'background-color: #f8f9fa; color: #6c757d;', // Apply styles directly
                                            ]),

                                        TextInput::make('adult_price')
                                            ->label('Price (Adult)')
                                            ->numeric()
                                            ->live(onBlur: true)
                                            ->default(0)
                                            ->prefix('₹')
                                            ->readonly(fn(Forms\Get $get) => !$get('manual'))
                                            ->extraAttributes(fn(Forms\Get $get) => [
                                                'class' => $get('manual') ? '' : 'readonly-field', // Add a custom class
                                                'style' => $get('manual') ? '' : 'background-color: #f8f9fa; color: #6c757d;', // Apply styles directly
                                            ]),

                                        TextInput::make('child_5_12_price')
                                            ->label('Price (Child 5-12 Years)')
                                            ->numeric()
                                            ->live(onBlur: true)
                                            ->default(0)
                                            ->prefix('₹')
                                            ->readonly(fn(Forms\Get $get) => !$get('manual'))
                                            ->extraAttributes(fn(Forms\Get $get) => [
                                                'class' => $get('manual') ? '' : 'readonly-field', // Add a custom class
                                                'style' => $get('manual') ? '' : 'background-color: #f8f9fa; color: #6c757d;', // Apply styles directly
                                            ]),

                                        TextInput::make('child_2_5_price')
                                            ->label('Price (Child 2-5 Years)')
                                            ->numeric()
                                            ->live(onBlur: true)
                                            ->default(0)
                                            ->prefix('₹')
                                            ->readonly(fn(Forms\Get $get) => !$get('manual'))
                                            ->extraAttributes(fn(Forms\Get $get) => [
                                                'class' => $get('manual') ? '' : 'readonly-field', // Add a custom class
                                                'style' => $get('manual') ? '' : 'background-color: #f8f9fa; color: #6c757d;', // Apply styles directly
                                            ]),

                                        TextInput::make('infant_price')
                                            ->label('Price (Infant)')
                                            ->numeric()
                                            ->live(onBlur: true)
                                            ->default(0)
                                            ->prefix('₹')
                                            ->readonly(fn(Forms\Get $get) => !$get('manual'))
                                            ->extraAttributes(fn(Forms\Get $get) => [
                                                'class' => $get('manual') ? '' : 'readonly-field', // Add a custom class
                                                'style' => $get('manual') ? '' : 'background-color: #f8f9fa; color: #6c757d;', // Apply styles directly
                                            ]),
                                    ])
                                    ->columns(2)
                                    ->addActionLabel('Add Water Sports Activity'),
                            ]),

                        Step::make('Review')
                            ->icon('heroicon-o-check-circle')
                            ->schema([
                                View::make('filament.forms.package-review'),
                                TextInput::make('margin')
                                    ->label('Margin per traveller')
                                    ->required()
                                    ->prefix('₹')
                                    ->numeric()
                                    ->live(onBlur: true)
                                    ->default(5),
                                Select::make('price_display')
                                    ->label('Prices the customer sees')
                                    ->options([
                                        'sections' => 'Total, with a price for hotels, cabs, ferries and so on',
                                        'total' => 'Total and per person only',
                                    ])
                                    ->default('sections')
                                    ->required()
                                    ->selectablePlaceholder(false)
                                    ->helperText('Your margin is never shown: it is spread over the section prices.'),
                                Select::make('design')
                                    ->label('Design the customer sees')
                                    ->options(array_map(fn ($design) => $design[0], CustomerPage::DESIGNS))
                                    ->placeholder('Default design')
                                    ->helperText('See all designs and change the default under Quotation design.'),
                                Checkbox::make('voucher')
                                    ->label('Booking confirmed')
                                    ->helperText('Shown as "Confirmed" on the payment voucher.'),
                            ]),
                ])
                    // New packages go step by step; saved ones can jump to any step and save from there.
                    ->skippable($form->getOperation() !== 'create')
                    ->submitAction($form->getOperation() === 'create'
                        ? new HtmlString(Blade::render('<x-filament::button type="submit">Create custom package</x-filament::button>'))
                        : null)
                    ->extraAttributes(['class' => 'tc-steps'])
                    ->columnSpan(['2xl' => 3]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['customers', 'user']))
            ->columns([
                TextColumn::make('id')
                    ->label('No.')
                    ->sortable()
                    ->searchable(),
                static::agencyColumn(),
                TextColumn::make('customers.customer')
                    ->label('Customer')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Custom package')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('customers.number')
                    ->label('Contact')
                    ->prefix('+91-')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('dateofarrival')
                    ->label('Arrives')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('days')
                    ->label('Days')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->since()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('voucher')
                    ->label('Booking')
                    ->badge()
                    ->state(fn (CustomPackage $record) => $record->bookingStatus())
                    ->color(fn ($state) => ['Confirmed' => 'success', 'Accepted by customer' => 'info', 'Lost' => 'gray'][$state] ?? 'warning')
                    ->description(fn (CustomPackage $record) => $record->accepted_at
                        ? "{$record->accepted_by}, ₹" . number_format($record->accepted_total) . ', ' . $record->accepted_at->format('d M Y')
                        : null)
                    ->sortable(),
                TextColumn::make('viewed_at')
                    ->label('Opened by customer')
                    ->since()
                    ->placeholder('Not yet')
                    ->sortable(),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                static::agencyFilter(),
                Tables\Filters\SelectFilter::make('booking')
                    ->label('Booking')
                    ->options(['accepted' => 'Accepted by customer', 'confirmed' => 'Confirmed', 'open' => 'Not confirmed', 'lost' => 'Lost'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'confirmed' => $query->where('voucher', true),
                        'accepted' => $query->where('voucher', false)->whereNull('lost_at')->whereNotNull('accepted_at'),
                        'open' => $query->where('voucher', false)->whereNull('lost_at')->whereNull('accepted_at'),
                        'lost' => $query->whereNotNull('lost_at'),
                        default => $query,
                    }),
            ])
            ->actions([
                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(fn (CustomPackage $record) => static::whatsAppUrl($record))
                    ->openUrlInNewTab(),
                ActionGroup::make([
                    Action::make('View Doc')
                        ->label('Open customer page')
                        ->icon('heroicon-o-eye')
                        ->url(fn (CustomPackage $record) => static::customerPath($record))
                        ->openUrlInNewTab()
                        ->color('info'),
                    Tables\Actions\EditAction::make(),
                    Action::make('lost')
                        ->label(fn (CustomPackage $record) => $record->lost_at ? 'Reopen quote' : 'Mark as lost')
                        ->icon(fn (CustomPackage $record) => $record->lost_at ? 'heroicon-o-arrow-uturn-left' : 'heroicon-o-x-circle')
                        ->color('gray')
                        ->hidden(fn (CustomPackage $record) => (bool) $record->voucher)
                        ->action(function (CustomPackage $record) {
                            $record->lost_at = $record->lost_at ? null : now();
                            $record->save();
                        }),
                    DeleteAction::make(),
                    ReplicateAction::make()->label('Duplicate')
                        ->excludeAttributes(CustomPackage::TRACKING)
                        ->visible(fn () => static::canCreate()),
                ])
            // First, so WhatsApp is in view without scrolling the wide table.
            ], position: Tables\Enums\ActionsPosition::BeforeColumns)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),

                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ]);
    }

    // After a plan ends, saved packages stay usable but no new ones can be made.
    public static function canCreate(): bool
    {
        return static::seesAllAgencies() || ! auth()->user()->account()->planEnded();
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomPackages::route('/'),
            'create' => Pages\CreateCustomPackage::route('/create'),
            'edit' => Pages\EditCustomPackage::route('/{record}/edit'),
        ];
    }

    // The secret link a customer opens without logging in.
    private static function customerPath(CustomPackage $package): string
    {
        return URL::signedRoute('CustomPackage.pdf.view', $package, absolute: false);
    }

    public static function whatsAppUrl(CustomPackage $package): string
    {
        return WhatsApp::url($package->customers?->number, "Hello {$package->customers?->customer},\n\nYour travel package is ready. You can see the full plan here:\n"
            . url(static::customerPath($package)) . "\n\n{$package->user?->name}");
    }

    public static function populateCustomerData(?Customers $customer, Set $set): void
    {
        if ($customer) {
            $set('customers_id', $customer->id);
            $set('number', $customer->number);
        }
    }

    private static function tripNights(Get $get): ?int
    {
        if (blank($get('dateofarrival')) || blank($get('dateofdeparture'))) {
            return null;
        }
        $nights = (int) Carbon::parse($get('dateofarrival'))->startOfDay()->diffInDays(Carbon::parse($get('dateofdeparture'))->startOfDay());

        return $nights >= 0 ? $nights : null;
    }

    private static function datesChanged(Get $get, Set $set): void
    {
        if (($nights = self::tripNights($get)) !== null) {
            $set('nights', $nights);
            $set('days', $nights + 1);
        }
    }

    // The vehicle price depends on the group size.
    private static function groupChanged(Get $get, Set $set): void
    {
        if ($get('vehicle')) {
            self::updateVehiclePrice($get, $set);
        }
    }

    // Hotels are shared but room prices are private: only the package's own agency's, plus rooms already saved on it.
    // With the starter set, the admins' prices fill in for hotels the agency has not priced itself.
    private static function rooms(Get $get, ?CustomPackage $record): Builder
    {
        $agency = static::seesAllAgencies() ? $get('../../user_id') : auth()->user()?->agencyId();

        return RoomCategory::query()->where(fn ($query) => $query->where('user_id', $agency)
            ->when(User::find($agency)?->starter_set, fn ($query) => $query->orWhere(fn ($query) => $query
                ->whereIn('user_id', User::admins())
                ->whereNotIn('hotel_id', RoomCategory::where('user_id', $agency)->select('hotel_id'))))
            ->orWhereIn('id', collect($record?->rooms)->pluck('room_type')->filter()));
    }

    // Rooms without a seasonal rate keep their normal one.
    private static function seasonalRate(RoomCategory $room, string $meal): string
    {
        return filled($room->{"{$meal}_seasonal"}) ? $room->{"{$meal}_seasonal"} : $room->$meal;
    }

    private static function ferryPrices(Forms\Get $get): Collection
    {
        return collect(Ferry::find($get('cruz'))?->price);
    }

    private static function updateVehiclePrice(Forms\Get $get, Set $set): void
    {
        $people = (int) $get('adults') + (int) $get('childgreaterthan5');
        $price = PackagePrice::vehicles($get('vehicle') ?? [], $people);
        $set('price', $price);

        if ($price === null) {
            Notification::make()
                ->warning()
                ->title("No vehicle price is saved for {$people} people")
                ->body('Please type the vehicle total yourself in the Transport step.')
                ->send();
        }
    }
}
