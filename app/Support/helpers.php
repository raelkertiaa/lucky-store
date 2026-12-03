<?php

if (! function_exists('rb')) {
    /**
     * Harga singkat ala percakapan sehari-hari.
     * rb(30000) → "30rb", rb(47500) → "Rp 47.500" (bukan kelipatan ribuan)
     */
    function rb(int|float|string|null $amount): string
    {
        $n = (int) $amount;

        return ($n >= 1000 && $n % 1000 === 0) ? ($n / 1000) . 'rb' : rupiah($n);
    }
}