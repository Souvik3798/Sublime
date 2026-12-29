@php $number = preg_replace('/\D/', '', (string) config('tourcraft.whatsapp')); @endphp
<p>
    Contact Tour Craft
    @if ($number) on WhatsApp at <a href="https://wa.me/{{ $number }}">+{{ $number }}</a>@endif
    @if ($number && config('tourcraft.email')) or @endif
    @if (config('tourcraft.email')) by email at <a href="mailto:{{ config('tourcraft.email') }}">{{ config('tourcraft.email') }}</a>@endif
    @unless ($number || config('tourcraft.email')) through the person who set up your account @endunless.
</p>
