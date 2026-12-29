<?php

namespace App\Support;

// Opens WhatsApp with the message typed in; the person presses send. No WhatsApp API involved.
class WhatsApp
{
    public static function url(?string $number, string $text): string
    {
        return 'https://wa.me/' . static::number($number) . '?text=' . rawurlencode($text);
    }

    // Empty for a number that cannot be right: WhatsApp then asks which contact to send to.
    public static function number(?string $number): string
    {
        $first = trim(preg_split('/[,\/]/', (string) $number)[0]);
        $digits = ltrim(preg_replace('/\D/', '', $first), '0');
        if (strlen($digits) === 10 && ! str_starts_with($first, '+')) {
            return "91{$digits}";
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : '';
    }
}
