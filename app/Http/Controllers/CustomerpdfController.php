<?php

namespace App\Http\Controllers;

use App\Models\CustomPackage;
use App\Support\PackagePrice;

class CustomerpdfController extends Controller
{
    public function view(CustomPackage $record)
    {
        $ultimatePrice = PackagePrice::calculate($record->attributesToArray(), $record->customers)['perPerson'];

        return view('pdf.package', compact('record', 'ultimatePrice'));
    }
}
