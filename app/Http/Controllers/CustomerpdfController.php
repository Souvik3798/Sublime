<?php

namespace App\Http\Controllers;

use App\Models\CustomPackage;
use App\Notifications\QuotationAccepted;
use App\Support\CustomerPage;
use App\Support\PackagePrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class CustomerpdfController extends Controller
{
    public function view(CustomPackage $record)
    {
        // Not the agency looking at it, nor WhatsApp fetching the page to draw its link preview.
        if (! auth()->check() && ! preg_match('/whatsapp|facebook|bot|crawl|spider|preview/i', (string) request()->userAgent())) {
            CustomPackage::whereKey($record->id)->toBase()->update(['viewed_at' => now()]);
        }

        return view('pdf.package', CustomerPage::data($record));
    }

    public function accept(Request $request, CustomPackage $record)
    {
        // The agency can open the same link, but only the customer can say yes.
        abort_if(auth()->check(), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'total' => ['required', 'integer']],
            ['name.required' => 'Please write your name.']);
        $page = redirect(URL::signedRoute('CustomPackage.pdf.view', $record, absolute: false) . '#confirm');
        $total = (int) round(PackagePrice::calculate($record->attributesToArray(), $record->customers)['total']);

        if (! $record->openForAcceptance()) {
            return $page;
        }
        if ((int) $data['total'] !== $total) {
            return $page->with('notice', 'The price changed while this page was open. Please check the new total.');
        }

        // Only the first of two quick taps counts, so the agency gets one email.
        $accepted = CustomPackage::whereKey($record->id)
            ->where(fn ($query) => $query->whereNull('accepted_at')->orWhere('accepted_total', '!=', $total))
            ->update(['accepted_at' => now(), 'accepted_by' => $data['name'], 'accepted_total' => $total]);
        if ($accepted) {
            $record->user?->notify(new QuotationAccepted($record->refresh()));
        }

        return $page;
    }
}
