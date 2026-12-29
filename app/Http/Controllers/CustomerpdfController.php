<?php

namespace App\Http\Controllers;

use App\Models\CustomPackage;
use App\Support\PackagePrice;

class CustomerpdfController extends Controller
{
    public function view(CustomPackage $record)
    {
        // Not the agency looking at it, nor WhatsApp fetching the page to draw its link preview.
        if (! auth()->check() && ! preg_match('/whatsapp|facebook|bot|crawl|spider|preview/i', (string) request()->userAgent())) {
            CustomPackage::whereKey($record->id)->toBase()->update(['viewed_at' => now()]);
        }

        $ultimatePrice = PackagePrice::calculate($record->attributesToArray(), $record->customers)['perPerson'];

        return view('pdf.package', compact('record', 'ultimatePrice'));
    }
}
