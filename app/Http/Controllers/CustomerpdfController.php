<?php

namespace App\Http\Controllers;

use App\Models\CustomPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CustomerpdfController extends Controller
{
    public function view(CustomPackage $record)
    {
        $extracustomer = 0;
        $totalcustomers = 0;
        $childwithbed = 0;
        $childwithoutbed = 0;
        $totalroom = 0;
        $totaladultmatress = 0;
        $totalextrameal = 0;
        $totalmap = 0;
        $totalap = 0;
        $totalcruz = 0;
        $totalvehicle = 0;
        $totaladdon = 0;
        $grandtotal = 0;
        $fee = 0;
        $waterSportsTotal = 0;

        // Calculate total customers and extra customers
        $totalcustomers = $record->customers->adults;
        $childwithbed = $record->customers->childgreaterthan5;
        $childwithoutbed = $record->customers->childlessthan5;

        // Calculate total cruz costs
        $adultcruz = 0;
        $childcruz = 0;
        $totalcruzpassenger = $totalcustomers + $childwithbed;

        foreach ($record->cruz ?? [] as $cruz) {
            $adultcruz += ($cruz['price_adult'] ?? 0) * $totalcruzpassenger;
            $childcruz += ($cruz['price_infant'] ?? 0) * $childwithoutbed;
        }

        $totalvehicle = $record->price + $record->luggage;

        // Calculate total fee
        $fee = $record->fee * ($record->customers->adults + $record->customers->childgreaterthan5 + $record->customers->childlessthan5);

        // Calculate total addon costs
        foreach ($record->addons ?? [] as $addon) {
            $totaladdon += ($addon['price'] ?? 0);
        }

        // Calculate water sports costs
        if (!empty($record->water_sports)) {
            foreach ($record->water_sports as $activity) {
                $waterSportsTotal += (($activity['adult_price'] ?? 0) * $totalcustomers);
                $waterSportsTotal += (($activity['child_5_12_price'] ?? 0) * $childwithbed);
                $waterSportsTotal += (($activity['child_2_5_price'] ?? 0) * $childwithoutbed);
                $waterSportsTotal += (($activity['infant_price'] ?? 0));
            }
        }

        // Calculate total hotel costs
        $totalHotelCost = 0;
        if (!empty($record->rooms)) {
            foreach ($record->rooms as $room) {
                $totalHotelCost += (($room['price'] ?? 0) * ($room['no_of_room'] ?? 0));
                $totalHotelCost += ($room['adult_mattress_price'] ?? 0);
                $totalHotelCost += ($room['extra_person_mattress'] ?? 0);
                $totalHotelCost += ($room['child_with_mattress_price'] ?? 0);
                $totalHotelCost += ($room['surge_charges'] ?? 0);
                $totalHotelCost += ($room['gala_dinner_24_dec'] ?? 0);
                $totalHotelCost += ($room['gala_dinner_31_dec'] ?? 0);
            }
        }

        $extras = $adultcruz + $childcruz + $totalvehicle + $totaladdon + $fee + $waterSportsTotal;
        $margin = $record->margin * ($record->customers->adults + $record->customers->childgreaterthan5 + $record->customers->childlessthan5);

        // Calculate ultimate price per person
        $totalPersons = max(1, $record->customers->adults + $record->customers->childgreaterthan5);
        $ultimatePrice = ($totalHotelCost + $extras + $margin) / $totalPersons;

        // Return the view (unchanged)
        return view('pdf.package', compact('record', 'ultimatePrice'));
    }
}
