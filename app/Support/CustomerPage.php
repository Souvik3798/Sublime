<?php

namespace App\Support;

use App\Models\Addon;
use App\Models\Cab;
use App\Models\CustomPackage;
use App\Models\destination;
use App\Models\Entryfees;
use App\Models\Ferry;
use App\Models\Hotel;
use App\Models\HotelCategory;
use App\Models\HotelImage;
use App\Models\Kindlynote;
use App\Models\Refund;
use App\Models\RoomCategory;
use App\Models\Termsandconditions;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Everything the customer's package page shows, ready to print.
class CustomerPage
{
    // Name and description per design. The first is the default; the others have a view in resources/views/pdf/designs.
    public const DESIGNS = [
        'letter' => ['Letter', 'Blue ink on white paper, like a handwritten quotation.'],
        'lagoon' => ['Lagoon', 'A large photo on top, sea green, with big hotel photos.'],
        'ticket' => ['Ferry ticket', 'Yellow and navy. Every day and hotel is its own ticket.'],
        'magazine' => ['Magazine', 'Plum and pink, with large headlines and tall photos.'],
        'executive' => ['Executive', 'Maroon side column and compact text, for companies and groups.'],
        'evening' => ['Evening', 'Gold on deep indigo, centred, for honeymoons. Prints on white.'],
    ];

    private const PORTS = ['PB' => 'Port Blair', 'HL' => 'Havelock', 'NL' => 'Neil Island'];

    private const MEALS = ['cp' => 'Breakfast', 'map' => 'Breakfast, and lunch or dinner', 'ap' => 'All meals'];

    public static function data(CustomPackage $package): array
    {
        $customer = $package->customers;
        $price = PackagePrice::calculate($package->attributesToArray());
        $stays = static::stays($package);

        return [
            'record' => $package,
            'agency' => $package->user,
            'design' => isset(self::DESIGNS[$package->design]) ? $package->design : static::agencyDesign($package->user),
            'customer' => $customer,
            'price' => $price,
            'sections' => $package->price_display === 'sections' ? PackagePrice::sellingSections($price) : [],
            'travellers' => static::travellers($package),
            'route' => $stays->pluck('place')->filter()->unique()->values(),
            'stays' => $stays,
            'days' => static::days($package, $stays),
            'ferries' => static::ferries($package),
            'cabs' => Cab::findMany($package->vehicle ?? [])->pluck('Title')->unique()->values(),
            'entries' => Entryfees::findMany($package->place ?? [])->pluck('place')->unique()->values(),
            'extras' => static::extras($package),
            'refunds' => static::points(Refund::class, $package),
            'terms' => static::points(Termsandconditions::class, $package),
            'notes' => static::points(Kindlynote::class, $package),
        ];
    }

    public static function agencyDesign(?User $agency): string
    {
        return isset(self::DESIGNS[$agency?->design]) ? $agency->design : array_key_first(self::DESIGNS);
    }

    /** The agency's own points, without the bullets some type in themselves and without blank ones. */
    private static function points(string $model, CustomPackage $package): Collection
    {
        return AgencyOrigin::points($model, $package)->pluck('point')
            ->map(fn ($point) => preg_replace('/^[\s•]+/u', '', (string) $point))->filter()->values();
    }

    private static function travellers(CustomPackage $package): string
    {
        return collect([
            [(int) $package->adults, 'adult', 'adults', ''],
            [(int) $package->childgreaterthan5, 'child', 'children', ' (5 to 12)'],
            [(int) $package->childlessthan5, 'child', 'children', ' (under 5)'],
        ])->filter(fn ($group) => $group[0] > 0)
            ->map(fn ($group) => $group[0] . ' ' . ($group[0] === 1 ? $group[1] : $group[2]) . $group[3])
            ->join(', ');
    }

    /** One entry per stay: nights in a row in the same room are shown together. */
    private static function stays(CustomPackage $package): Collection
    {
        $rooms = collect($package->rooms)->sortBy(fn ($room) => (int) ($room['days'] ?? 0));
        $hotels = Hotel::findMany($rooms->pluck('hotel_name'))->keyBy('id');
        $types = HotelCategory::findMany($rooms->pluck('hotel_type'))->keyBy('id');
        $roomTypes = RoomCategory::findMany($rooms->pluck('room_type'))->keyBy('id');
        $places = destination::findMany($rooms->pluck('location'))->keyBy('id');

        $stays = [];
        foreach ($rooms as $room) {
            $night = (int) ($room['days'] ?? 0);
            $same = implode('|', array_map(fn ($key) => $room[$key] ?? '', ['hotel_name', 'room_type', 'meal_plan', 'no_of_room']));
            $last = array_key_last($stays);
            if ($last !== null && $stays[$last]['same'] === $same && $stays[$last]['to'] === $night - 1) {
                $stays[$last]['to'] = $night;
                continue;
            }
            $roomType = $roomTypes->get($room['room_type'] ?? null);
            $stays[] = [
                'same' => $same,
                'from' => $night,
                'to' => $night,
                'hotel' => $hotels->get($room['hotel_name'] ?? null)?->hotelName ?? 'Hotel to be confirmed',
                'place' => $places->get($room['location'] ?? null)?->Title,
                'type' => $types->get($room['hotel_type'] ?? null)?->category,
                'room' => $roomType?->category,
                'rooms' => (int) ($room['no_of_room'] ?? 0),
                'meals' => self::MEALS[$room['meal_plan'] ?? ''] ?? null,
                'photos' => filled($room['hotel_name'] ?? null)
                    ? array_slice(array_values(HotelImage::forRoom($package, $room, $roomType)?->images ?? []), 0, 4)
                    : [],
            ];
        }

        return collect($stays);
    }

    private static function days(CustomPackage $package, Collection $stays): Collection
    {
        return collect($package->itinerary)->values()->map(function ($day, $index) use ($package, $stays) {
            $number = (int) ($day['days'] ?? 0) ?: $index + 1;
            $title = $day['name'] ?? "Day {$number}";
            $summary = $day['description'] ?? null;

            return [
                'number' => $number,
                'date' => static::date($package, $number),
                'title' => $title,
                'summary' => $summary !== null && strcasecmp(trim($summary), trim($title)) !== 0 ? $summary : null,
                // Typed by the agency in a rich editor, opened by customers and by the admin.
                'text' => str((string) ($day['longdescription'] ?? ''))->sanitizeHtml()->toString(),
                'places' => array_filter((array) ($day['locations'] ?? [])),
                'stay' => $stays->first(fn ($stay) => $stay['from'] <= $number && $stay['to'] >= $number),
            ];
        })->sortBy('number')->values();
    }

    public static function date(CustomPackage $package, int $day): ?Carbon
    {
        return $package->dateofarrival?->addDays(max(0, $day - 1));
    }

    private static function ferries(CustomPackage $package): Collection
    {
        $names = Ferry::findMany(array_column($package->cruz ?? [], 'cruz'))->pluck('Title', 'id');

        return collect($package->cruz)->filter(fn ($trip) => filled($trip['cruz'] ?? null))->map(fn ($trip) => [
            'name' => $names->get($trip['cruz']) ?? 'Ferry',
            'route' => collect(explode('-', (string) ($trip['source'] ?? '')))->map(fn ($port) => self::PORTS[$port] ?? $port)->filter()->join(' to '),
            'class' => ($trip['class'] ?? null) === 'Magesty' ? 'Majesty' : ($trip['class'] ?? null),
        ])->values();
    }

    private static function extras(CustomPackage $package): Collection
    {
        $names = Addon::findMany(array_filter(array_column($package->addons ?? [], 'addon')))->pluck('name', 'id');
        $day = fn (array $item, string $key) => filled($item[$key] ?? null) ? 'Day ' . preg_replace('/\D/', '', $item[$key]) : null;

        return collect($package->addons)->filter(fn ($addon) => $names->has($addon['addon'] ?? null))
            ->map(fn ($addon) => ['name' => $names->get($addon['addon']), 'detail' => collect([$day($addon, 'days'), $addon['source'] ?? null, $addon['notes'] ?? null])->filter()->join(', ')])
            ->concat(collect($package->water_sports)->filter(fn ($sport) => filled($sport['activity_name'] ?? null))
                ->map(fn ($sport) => ['name' => $sport['activity_name'], 'detail' => collect([$day($sport, 'Day'), $sport['description'] ?? null])->filter()->join(', ')]))
            ->values();
    }
}
