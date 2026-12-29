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

    /**
     * What each part costs the customer, in whole rupees that add up to the total. The margin is spread over
     * the parts, never listed: a price list of bare costs would show the customer what the agency earns.
     */
    public static function sellingSections(array $price): array
    {
        $labels = ['Hotels' => 'Hotels and meals', 'Vehicles & luggage' => 'Cabs and transfers', 'Cruise' => 'Ferry tickets',
            'Entry fees' => 'Entry tickets', 'Add-ons' => 'Extras', 'Water sports' => 'Water sports'];
        $costs = array_filter(array_intersect_key($price['lines'], $labels), fn ($cost) => $cost > 0);
        $total = (int) round($price['total']);
        // One part would only repeat the total.
        if (count($costs) < 2 || $total <= 0) {
            return [];
        }

        arsort($costs);
        $sections = [];
        foreach ($costs as $name => $cost) {
            $sections[$labels[$name]] = (int) round($cost / array_sum($costs) * $total);
        }
        // The largest part takes the rounding, so the list always adds up.
        $sections[array_key_first($sections)] += $total - array_sum($sections);

        return $sections;
    }

    /** Null when a chosen cab has no price for this group size, so it must be entered by hand. */
    public static function vehicles(array $cabIds, int $people): ?float
    {
        $total = 0;
        foreach (Cab::findMany($cabIds) as $cab) {
            $prices = collect($cab->price)->pluck('price', 'vehicle_type');
            $price = match (true) {
                $people <= 7 => $prices->get('7'),
                // Too many for one 7-seater: one bigger vehicle or two 7-seaters, whichever costs less.
                $people <= 9 => collect([$prices->get('13'), $prices->get('17'), 2 * (float) $prices->get('7')])
                    ->filter(fn ($price) => (float) $price > 0)->min(),
                $people <= 13 => filled($prices->get('13')) ? $prices->get('13') : $prices->get('17'),
                $people <= 17 => $prices->get('17'),
                $people <= 25 => $prices->get('26'),
                default => null,
            };

            if (blank($price)) {
                return null;
            }
            $total += (float) $price;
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
