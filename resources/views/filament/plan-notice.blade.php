@php
    $user = auth()->user()?->account();
    $daysLeft = $user?->planDaysLeft();
@endphp
@if ($daysLeft !== null && $daysLeft <= 7)
    <div role="status" class="mt-6 rounded-xl bg-white p-4 text-sm font-medium text-gray-950 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:text-white dark:ring-white/10">
        @if ($daysLeft < 0)
            Your plan ended on {{ $user->plan_ends_on->format('d M Y') }}. Your saved packages and customer links still work, but you cannot make new packages. Please contact Tour Craft to renew.
        @else
            Your plan ends {{ $daysLeft === 0 ? 'today' : 'on ' . $user->plan_ends_on->format('d M Y') }}. Please contact Tour Craft to renew.
        @endif
    </div>
@endif
