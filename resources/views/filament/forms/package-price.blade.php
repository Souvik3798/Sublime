@php
    $data = $getLivewire()->data ?? [];
    $customer = App\Models\Customers::find($data['customers_id'] ?? null);
    $price = App\Support\PackagePrice::calculate($data, $customer);
    $money = fn ($amount) => '₹' . number_format($amount);
@endphp

<div class="tc-price rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    {{-- The panels ship precompiled CSS, so the layout is written here instead of with new Tailwind classes. --}}
    <style>
        div:has(> .tc-price) { position: sticky; top: 4.5rem; z-index: 10; align-self: start; }
        .tc-price dl { display: flex; flex-wrap: wrap; gap: .25rem 1.25rem; font-size: .8125rem; }
        .tc-price dl > div { display: flex; justify-content: space-between; gap: .4rem; }
        .tc-price dt { opacity: .7; }
        .tc-price dd { font-variant-numeric: tabular-nums; font-weight: 500; }
        .tc-price .tc-zero { opacity: .5; }
        .tc-price .tc-totals { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .25rem 1.5rem; margin-bottom: .5rem; }
        .tc-price .tc-totals strong { font-size: 1.25rem; font-variant-numeric: tabular-nums; }
        .tc-steps .fi-fo-wizard-header-step-button { padding: .75rem .9rem; gap: .5rem; }
        .tc-steps .fi-fo-wizard-header-step-icon-ctn { width: 2rem; height: 2rem; }
        .tc-steps .fi-fo-wizard-header-step-icon { width: 1.1rem; height: 1.1rem; }
        @media (max-width: 767px) { .tc-steps .fi-fo-wizard-header-step:not(.fi-active) { display: none; } }
        @media (max-width: 639px) { .tc-price dl { display: none; } }
        @media (min-width: 1536px) {
            div:has(> .tc-price) { order: 1; }
            .tc-price dl { flex-direction: column; gap: .6rem; font-size: .875rem; }
            .tc-price .tc-totals { flex-direction: column; margin-bottom: 1rem; }
            .tc-price .tc-totals strong { display: block; font-size: 1.75rem; line-height: 1.3; }
        }
    </style>

    <div class="tc-totals" aria-live="polite">
        <div>Package total <strong>{{ $money($price['total']) }}</strong></div>
        <div>
            @if ($customer)
                Per person ({{ $price['payingPersons'] }}) <strong>{{ $money($price['perPerson']) }}</strong>
            @else
                Choose a customer to see the full price
            @endif
        </div>
    </div>
    <dl>
        @foreach ($price['lines'] as $label => $amount)
            <div @class(['tc-zero' => ! $amount])>
                <dt>{{ $label }}</dt>
                <dd>{{ $money($amount) }}</dd>
            </div>
        @endforeach
    </dl>
</div>
