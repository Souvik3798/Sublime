<?php

namespace App\Support;

use App\Models\Cab;
use App\Models\Customers;

// The one place a package is priced: used by the form's live summary and by the customer document.
class PackagePrice
{
    public static function calculate(array $package, ?Customers $customer): array
    {
        $adults = (int) $customer?->adults;
        $children = (int) $customer?->childgreaterthan5;
        $infants = (int) $customer?->childlessthan5;
        $everyone = $adults + $children + $infants;

        $lines = [
            'Hotels' => self::sum($package['rooms'] ?? [], fn ($room) => self::num($room, 'price') * self::num($room, 'no_of_room')
                + self::num($room, 'adult_mattress_price')
                + self::num($room, 'extra_person_mattress')
                + self::num($room, 'child_with_mattress_price')
                + self::num($room, 'surge_charges')
                + self::num($room, 'gala_dinner_24_dec')
                + self::num($room, 'gala_dinner_31_dec')),
            'Vehicles & luggage' => self::num($package, 'price') + self::num($package, 'luggage'),
            'Cruise' => self::sum($package['cruz'] ?? [], fn ($cruise) => self::num($cruise, 'price_adult') * ($adults + $children)
                + self::num($cruise, 'price_infant') * $infants),
            'Entry fees' => self::num($package, 'fee') * $everyone,
            'Add-ons' => self::sum($package['addons'] ?? [], fn ($addon) => self::num($addon, 'price')),
            'Water sports' => self::sum($package['water_sports'] ?? [], fn ($activity) => self::num($activity, 'adult_price') * $adults
                + self::num($activity, 'child_5_12_price') * $children
                + self::num($activity, 'child_2_5_price') * $infants
                + self::num($activity, 'infant_price')),
            'Margin' => self::num($package, 'margin') * $everyone,
        ];

        // Children under 5 add to the cost but do not share the per-person price.
        $payingPersons = max(1, $adults + $children);
        $total = array_sum($lines);

        return [
            'lines' => $lines,
            'total' => $total,
            'payingPersons' => $payingPersons,
            'perPerson' => $total / $payingPersons,
        ];
    }

    /** Null when a chosen cab has no price for this group size, so it must be entered by hand. */
    public static function vehicles(array $cabIds, int $people): ?float
    {
        $seats = match (true) {
            $people <= 9 => ['7'],
            $people <= 13 => ['13', '17'],
            $people <= 17 => ['17'],
            $people <= 25 => ['26'],
            default => [],
        };

        $total = 0;
        foreach (Cab::findMany($cabIds) as $cab) {
            $prices = collect($cab->price)->pluck('price', 'vehicle_type');
            $seat = collect($seats)->first(fn ($seat) => filled($prices->get($seat)));

            if ($seat === null) {
                return null;
            }
            $total += (float) $prices->get($seat);
        }

        return $total;
    }

    private static function sum(?array $items, callable $price): float
    {
        return array_sum(array_map($price, $items ?? []));
    }

    // Form values can still be blank or half typed while the live summary is shown.
    private static function num(array $values, string $key): float
    {
        return is_numeric($values[$key] ?? null) ? (float) $values[$key] : 0;
    }
}
