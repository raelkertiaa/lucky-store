<?php

if (! function_exists('rupiah')) {
    /**
     * Format angka ke Rupiah tanpa desimal.
     * rupiah(50000) → "Rp 50.000"
     */
    function rupiah(int|float|string|null $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('rb')) {
    /**
     * Harga singkat ala percakapan sehari-hari.
     * rb(30000) → "30rb", rb(47500) → "Rp 47.500"
     */
    function rb(int|float|string|null $amount): string
    {
        $n = (int) $amount;

        return ($n >= 1000 && $n % 1000 === 0) ? ($n / 1000) . 'rb' : rupiah($n);
    }
}