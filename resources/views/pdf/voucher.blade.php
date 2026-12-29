@php
    // Embedded so the same page works in the browser and in the PDF.
    $disk = Illuminate\Support\Facades\Storage::disk('public');
    $logo = $agency->logo && $disk->exists($agency->logo)
        ? 'data:' . $disk->mimeType($agency->logo) . ';base64,' . base64_encode($disk->get($agency->logo))
        : null;
    $customer = $package->customers;
    $cruises = collect($package->cruz)->filter(fn ($cruise) => !empty($cruise['cruz']));
    $cabs = App\Models\Cab::whereIn('id', $package->vehicle ?? [])->pluck('Title');
    $money = fn ($amount) => '₹ ' . number_format((float) $amount, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voucher #{{ $record->id }} - {{ $customer->customer }}</title>
    <style>
        /* DejaVu Sans is the bundled PDF font that has the ₹ sign. */
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #1f2937; max-width: 800px; margin: 0 auto; padding: 16px; }
        h1 { font-size: 20px; margin: 0; color: #1d4ed8; }
        h2 { font-size: 14px; margin: 20px 0 6px; color: #1d4ed8; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px 8px; text-align: left; vertical-align: top; }
        .grid th, .grid td { border: 1px solid #d1d5db; }
        .grid th { background: #f3f4f6; }
        .header { border-bottom: 2px solid #1d4ed8; }
        .right { text-align: right; }
        .balance td, .balance th { font-weight: bold; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                @if ($logo)
                    <img src="{{ $logo }}" alt="{{ $agency->name }}" style="max-height: 70px; max-width: 160px;"><br>
                @endif
                <strong>{{ $agency->name }}</strong><br>
                @if ($agency->address) {{ $agency->address }}<br> @endif
                @if ($agency->phone) +91-{{ $agency->phone }}<br> @endif
                {{ $agency->email }}
                @if ($agency->website) <br>{{ $agency->website }} @endif
            </td>
            <td class="right">
                <h1>Payment Voucher</h1>
                Voucher No: {{ $record->id }}<br>
                Payment date: {{ $record->payment_date?->format('d F, Y') ?? 'N/A' }}<br>
                Booking: <strong>{{ $package->voucher ? 'Confirmed' : 'Pending confirmation' }}</strong>
            </td>
        </tr>
    </table>

    <h2>Guest &amp; Package</h2>
    <table class="grid">
        <tr><th>Guest</th><td>{{ $customer->customer }}</td><th>Mobile</th><td>+91-{{ $customer->number }}</td></tr>
        <tr><th>Arrival</th><td>{{ $customer->dateofarrival?->format('d F, Y') ?? 'N/A' }}</td><th>Departure</th><td>{{ $customer->dateofdeparture?->format('d F, Y') ?? 'N/A' }}</td></tr>
        <tr><th>Package</th><td>{{ $package->name }}</td><th>Duration</th><td>{{ $package->days }} Days / {{ $package->nights }} Nights</td></tr>
        <tr><th>Travellers</th><td colspan="3">{{ $customer->adults }} Adults, {{ $customer->childgreaterthan5 }} Children (5-12 yrs), {{ $customer->childlessthan5 }} Children (2-5 yrs)</td></tr>
    </table>

    @if ($rooms->isNotEmpty())
        <h2>Hotels</h2>
        <table class="grid">
            <tr><th>Day</th><th>Location</th><th>Hotel</th><th>Room</th><th>Meal plan</th><th>Rooms</th></tr>
            @foreach ($rooms as $room)
                <tr>
                    <td>{{ $room['days'] ?? '-' }}</td>
                    <td>{{ App\Models\destination::find($room['location'] ?? null)?->Title ?? '-' }}</td>
                    <td>{{ App\Models\Hotel::find($room['hotel_name'] ?? null)?->hotelName ?? '-' }}</td>
                    <td>{{ App\Models\RoomCategory::find($room['room_type'] ?? null)?->category ?? '-' }}</td>
                    <td>{{ strtoupper($room['meal_plan'] ?? '-') }}</td>
                    <td>{{ $room['no_of_room'] ?? '-' }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($cruises->isNotEmpty())
        <h2>Cruises</h2>
        <table class="grid">
            <tr><th>Cruise</th><th>Route</th><th>Class</th></tr>
            @foreach ($cruises as $cruise)
                <tr>
                    <td>{{ App\Models\Ferry::find($cruise['cruz'])?->Title ?? '-' }}</td>
                    <td>{{ $cruise['source'] ?? '-' }}</td>
                    <td>{{ $cruise['class'] ?? '-' }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($cabs->isNotEmpty())
        <h2>Transfers</h2>
        <p>{{ $cabs->implode(', ') }}</p>
    @endif

    <h2>Payment</h2>
    <table class="grid">
        <tr><th>Package total</th><td class="right">{{ $money($record->total_amount) }}</td></tr>
        <tr><th>Received with this voucher</th><td class="right">{{ $money($record->amount_paid) }}</td></tr>
        <tr><th>Total received to date</th><td class="right">{{ $money($paidToDate) }}</td></tr>
        <tr class="balance"><th>Balance due</th><td class="right">{{ $money($balance) }}</td></tr>
        <tr><th>Transaction details</th><td class="right">{{ $record->bank }}</td></tr>
        @if ($record->reference)
            <tr><th>Reference</th><td class="right">{{ $record->reference }}</td></tr>
        @endif
    </table>
</body>
</html>
