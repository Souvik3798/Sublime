@php
    $data = $getLivewire()->data ?? [];
    $customer = App\Models\Customers::find($data['customers_id'] ?? null);
    $rooms = collect($data['rooms'] ?? [])->sortBy(fn ($room) => (int) ($room['days'] ?? 0));
    $hotels = App\Models\Hotel::findMany($rooms->pluck('hotel_name')->filter())->pluck('hotelName', 'id');
    $ferries = App\Models\Ferry::findMany(collect($data['cruz'] ?? [])->pluck('cruz')->filter())->pluck('Title', 'id');
    $addons = App\Models\Addon::findMany(collect($data['addons'] ?? [])->pluck('addon')->filter())->pluck('name', 'id');

    $rows = [
        'Customer' => $customer ? "{$customer->customer} ({$customer->adults} adults, " . ($customer->childgreaterthan5 + $customer->childlessthan5) . ' children)' : null,
        'Travel dates' => $customer ? $customer->dateofarrival?->format('d M Y') . ' – ' . $customer->dateofdeparture?->format('d M Y') : null,
        'Package' => filled($data['name'] ?? null) ? "{$data['name']}, " . ($data['days'] ?? '?') . ' days / ' . ($data['nights'] ?? '?') . ' nights' : null,
        'Itinerary' => count($data['itinerary'] ?? []) ? count($data['itinerary']) . ' entries' : null,
        'Hotels' => $rooms->map(fn ($room) => 'Day ' . ($room['days'] ?? '?') . ': ' . ($hotels[$room['hotel_name'] ?? null] ?? '?') . ' × ' . ($room['no_of_room'] ?? '?') . ' (' . strtoupper($room['meal_plan'] ?? '?') . ')')->implode("\n"),
        'Cruise' => collect($data['cruz'] ?? [])->map(fn ($cruise) => trim(($ferries[$cruise['cruz'] ?? null] ?? '?') . ' ' . ($cruise['source'] ?? '') . ' ' . ($cruise['class'] ?? '')))->implode("\n"),
        'Vehicles' => App\Models\Cab::findMany($data['vehicle'] ?? [])->pluck('Title')->implode("\n"),
        'Add-ons' => collect($data['addons'] ?? [])->map(fn ($addon) => $addons[$addon['addon'] ?? null] ?? '?')->implode("\n"),
        'Water sports' => collect($data['water_sports'] ?? [])->pluck('activity_name')->filter()->implode("\n"),
    ];
@endphp

<dl class="divide-y divide-gray-200 text-sm dark:divide-white/10">
    @foreach ($rows as $label => $value)
        <div style="display: grid; grid-template-columns: 8rem 1fr; gap: 1rem; padding: .6rem 0;">
            <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
            <dd style="white-space: pre-line;">{{ filled($value) ? $value : 'Not added' }}</dd>
        </div>
    @endforeach
</dl>
