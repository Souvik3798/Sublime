<?php

namespace App\Http\Controllers;

use App\Models\payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class PaymentpdfController extends Controller
{
    public function view(payment $record)
    {
        return view('pdf.voucher', $this->voucherData($record));
    }

    public function pdf(payment $record)
    {
        $name = Str::slug($record->customers?->customer ?? '') ?: 'customer';

        return Pdf::loadView('pdf.voucher', $this->voucherData($record))
            ->download("voucher-{$record->id}-{$name}.pdf");
    }

    private function voucherData(payment $record): array
    {
        $package = $record->package;
        abort_if(! $package || ! $package->customers, 404, 'The package for this payment no longer exists.');

        $user = auth()->user();
        abort_unless(
            $user->isAdmin() || ($record->user_id === $user->agencyId() && $package->user_id === $user->agencyId()),
            403
        );

        // A package can quote several hotel categories; the payment stores the one that was booked.
        $rooms = collect($package->rooms)
            ->when($record->hotel_type, fn ($rooms, $type) => $rooms->where('hotel_type', $type))
            ->sortBy('days');

        $paidToDate = payment::where('custom_package', $record->custom_package)
            ->where('id', '<=', $record->id)
            ->sum('amount_paid');

        return [
            'record' => $record,
            'package' => $package,
            'agency' => $package->user,
            'rooms' => $rooms,
            'paidToDate' => $paidToDate,
            'balance' => max(0, $record->total_amount - $paidToDate),
        ];
    }
}
