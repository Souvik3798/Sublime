@php
    $number = preg_replace('/\D/', '', (string) config('tourcraft.whatsapp'));
    $text = rawurlencode('Hello, I run a travel agency and would like a demo of Tour Craft.');
@endphp
@if ($number)
    <a class="button go" href="https://wa.me/{{ $number }}?text={{ $text }}">Book a demo on WhatsApp</a>
@elseif (config('tourcraft.email'))
    <a class="button go" href="mailto:{{ config('tourcraft.email') }}?subject=Tour%20Craft%20demo">Book a demo by email</a>
@endif
