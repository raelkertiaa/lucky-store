import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // File-file yang dipindai Tailwind untuk mencari class yang dipakai.
    // Class yang tidak dipakai di file ini tidak ikut ke CSS akhir (supaya ringan).
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

        theme: {
        extend: {
            
            fontFamily: {
                // Toko: Jost (teks) + Bodoni Moda (judul, nama aroma)
                sans: ['Jost', ...defaultTheme.fontFamily.sans],
                serif: ['"Bodoni Moda"', ...defaultTheme.fontFamily.serif],
                // Panel admin tetap Inter (lebih nyaman untuk tabel & angka)
                ui: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                onyx: '#000000',        // latar toko: hitam murni
                charcoal: {
                    DEFAULT: '#14120E', // permukaan sedikit terangkat (footer, panel)
                    light: '#1F1B15',   // latar input
                    line: '#2A2418',    // garis halus bernuansa emas gelap
                },
                gold: {
                    DEFAULT: '#D99E1E', // emas logo: tombol utama, garis rak
                    light: '#E8C46A',   // harga
                    dark: '#A87812',
                    ink: '#000000',     // teks di atas emas
                },
                ivory: '#F3EEE3',       // teks utama
                silver: '#BDB6A6',      // teks pendukung
                muted: '#8F8878',       // teks keterangan
            },
        },
    },

    plugins: [forms],
};