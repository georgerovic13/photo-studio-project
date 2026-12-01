<?php

if (! function_exists('peso')) {
    /**
     * Format an amount in Philippine pesos, e.g. ₱15,000.00.
     */
    function peso(float|int|string|null $amount): string
    {
        return '₱'.number_format((float) $amount, 2);
    }
}

if (! function_exists('format_duration')) {
    /**
     * Turn a number of minutes into a compact human duration.
     */
    function format_duration(int $minutes): string
    {
        $minutes = max(0, $minutes);

        if ($minutes < 60) {
            return $minutes.' min';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest === 0 ? $hours.' hr' : $hours.' hr '.$rest.' min';
    }
}

if (! function_exists('money_to_cents')) {
    /**
     * Convert a decimal money string to integer cents without float math.
     */
    function money_to_cents(float|int|string|null $amount): int
    {
        $raw = trim((string) ($amount ?? '0'));
        $negative = str_starts_with($raw, '-');
        $raw = ltrim($raw, '+-');
        $raw = str_replace(',', '', $raw);

        if ($raw === '') {
            return 0;
        }

        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '0');
        $whole = $whole === '' ? '0' : $whole;
        $fraction = str_pad(substr($fraction, 0, 2), 2, '0');

        $cents = ((int) $whole * 100) + (int) $fraction;

        return $negative ? -$cents : $cents;
    }
}

if (! function_exists('cents_to_money')) {
    /**
     * Convert integer cents into a two-decimal money string.
     */
    function cents_to_money(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign.intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
