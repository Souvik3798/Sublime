<?php

namespace App\Http\Controllers;

use App\Models\CustomPackage;
use App\Notifications\QuotationAccepted;
use App\Support\CustomerPage;
use App\Support\PackagePrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;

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

    /** The agency's newest package in a design it has not chosen yet. */
    public function preview(string $design)
    {
        abort_unless(isset(CustomerPage::DESIGNS[$design]), 404);
        $record = CustomPackage::where('user_id', auth()->user()->agencyId())->latest('id')->firstOrFail();

        return view('pdf.package', ['design' => $design] + CustomerPage::data($record));
    }

    public function accept(Request $request, CustomPackage $record)
    {
        // The agency can open the same link, but only the customer can say yes.
        abort_if(auth()->check(), 403);
        $page = redirect(URL::signedRoute('CustomPackage.pdf.view', $record, absolute: false) . '#confirm');
        $total = (int) round(PackagePrice::calculate($record->attributesToArray())['total']);

        if (! $record->openForAcceptance()) {
            return $page;
        }

        // A forwarded link is not enough: the person must know the number this package was booked with.
        $check = Validator::make($request->all(), [
            'number' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) use ($record) {
                if (! $record->customers?->hasNumber($value)) {
                    $fail("This is not the number this package was made for. Please use the number you gave to {$record->user?->name}.");
                }
            }],
            'name' => ['nullable', 'string', 'max:100'],
            'total' => ['required', 'integer'],
        ], ['number.required' => 'Please write your mobile number.']);
        if ($check->fails()) {
            return $page->withErrors($check)->withInput();
        }
        $data = $check->validated();
        if ((int) $data['total'] !== $total) {
            return $page->withInput()->with('notice', 'The price changed while this page was open. Please check the new total.');
        }

        // Only the first of two quick taps counts, so the agency gets one email.
        $accepted = CustomPackage::whereKey($record->id)
            ->where(fn ($query) => $query->whereNull('accepted_at')->orWhere('accepted_total', '!=', $total))
            ->update(['accepted_at' => now(), 'accepted_by' => ($data['name'] ?? null) ?: $record->customers->customer, 'accepted_total' => $total]);
        if ($accepted) {
            $record->user?->notify(new QuotationAccepted($record->refresh()));
        }

        return $page;
    }
}
