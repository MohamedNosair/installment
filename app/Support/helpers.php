<?php

if (!function_exists('money')) {
    /** Format an amount in Egyptian pounds, e.g. money(1200) => "1,200.00 ج.م". */
    function money($amount, int $decimals = 2): string
    {
        return number_format((float) $amount, $decimals) . ' ج.م';
    }
}

if (!function_exists('whatsapp_number')) {
    /** Egyptian phone in wa.me format: "010 1234 5678" => "201012345678". Empty string if there's no number. */
    function whatsapp_number(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone ?? '');
        return str_starts_with($digits, '0') ? '2' . $digits : $digits;
    }
}
