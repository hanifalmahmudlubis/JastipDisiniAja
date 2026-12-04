import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Token desain revisi 7 "Toko" (DESIGN.md): warna & huruf mengikuti referensi toko modern.
 *   ocean = slate biru gelap #06141B…#4A5C6A (tombol, teks aksi), sun = beige hangat (hero, area foto kartu, chip),
 *   ink = netral hangat (teks, garis, latar), bloom = merah redup HANYA untuk error/bahaya.
 *   Bintang rating memakai emas #E5A100 (arbitrary value). Jangan memakai palet Tailwind lain di view.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/Enums/**/*.php',
        './app/Support/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'ui-sans-serif', 'system-ui', ...defaultTheme.fontFamily.sans],
                display: ['Archivo', 'Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            colors: {
                // Slate biru gelap (referensi warna 2) — tombol utama (900), teks aksi, baris kedua judul (600).
                ocean: {
                    50: '#F1F3F2', 100: '#E3E6E5', 200: '#CCD0CF', 300: '#B3BCBD', 400: '#9BA8AB',
                    500: '#6B7C88', 600: '#4A5C6A', 700: '#253745', 800: '#11212D', 900: '#06141B',
                },
                // Beige hangat — hero (200), area foto kartu (100), chip.
                sun: {
                    50: '#FBF9F6', 100: '#F5F1EB', 200: '#ECE5DB', 300: '#DED4C6', 400: '#C9BBA8',
                    500: '#B09F88', 600: '#8F7E68', 700: '#6E604E', 800: '#4F4538', 900: '#342D25',
                },
                // Coral lembut — garis bawah menu aktif, garis judul seksi, tombol sorot (teks di atasnya: ink-900).
                // Untuk TEKS kecil pakai coral-700 (kontras ≥ 4.5:1 di atas putih).
                coral: {
                    100: '#FDE3E1', 200: '#FAC4C0', 300: '#F7A29D', 400: '#F4807A', 500: '#F2605C', 600: '#D6443F', 700: '#B23A36',
                },
                // Biru debu (referensi 3 + 4) — latar hero, kotak gambar kartu, bagian bernuansa lembut.
                mist: {
                    50: '#F3F7FA', 100: '#E6EEF4', 200: '#CFDFEA', 300: '#9DBBD1', 400: '#7FA3BE',
                    500: '#5F88A7', 600: '#4A7090', 700: '#3A5B78', 800: '#2A4560', 900: '#1B3045',
                },
                // Merah redup — hanya error & aksi berbahaya.
                bloom: {
                    50: '#FBF1F0', 100: '#F6DEDC', 200: '#ECBDB9', 300: '#DD958F', 400: '#C96D66',
                    500: '#B0514A', 600: '#963F39', 700: '#7D312C', 800: '#622622', 900: '#4A1C19',
                },
                // Netral slate; teks utama 900 = #06141B, garis 300 = #CCD0CF, latar halaman 50.
                ink: {
                    50: '#F6F7F6', 100: '#EBEDEC', 200: '#DDE0DF', 300: '#CCD0CF', 400: '#9BA8AB',
                    500: '#5B6B76', 600: '#4A5C6A', 700: '#253745', 800: '#11212D', 900: '#06141B',
                },
            },
            // Sudut besar & tombol pil (referensi layout).
            borderRadius: {
                sm: '6px', DEFAULT: '8px', md: '8px', lg: '12px', xl: '16px', '2xl': '20px', '3xl': '28px',
            },
            keyframes: {
                'grow-x': {
                    '0%': { transform: 'scaleX(0)' },
                    '100%': { transform: 'scaleX(1)' },
                },
                'grow-y': {
                    '0%': { transform: 'scaleY(0)' },
                    '100%': { transform: 'scaleY(1)' },
                },
                'fade-up': {
                    '0%': { opacity: '0', transform: 'translateY(4px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'fade-in': {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                'slide-in-right': {
                    '0%': { opacity: '0', transform: 'translateX(32px)' },
                    '100%': { opacity: '1', transform: 'translateX(0)' },
                },
                'slide-in-left': {
                    '0%': { opacity: '0', transform: 'translateX(-32px)' },
                    '100%': { opacity: '1', transform: 'translateX(0)' },
                },
                'scale-in': {
                    '0%': { opacity: '0', transform: 'scale(0.94)' },
                    '100%': { opacity: '1', transform: 'scale(1)' },
                },
                float: {
                    '0%, 100%': { transform: 'translate(0, 0) scale(1)' },
                    '33%': { transform: 'translate(24px, -18px) scale(1.06)' },
                    '66%': { transform: 'translate(-16px, 12px) scale(0.96)' },
                },
                'gradient-x': {
                    '0%, 100%': { backgroundPosition: '0% 50%' },
                    '50%': { backgroundPosition: '100% 50%' },
                },
                shimmer: {
                    '0%': { backgroundPosition: '-200% 0' },
                    '100%': { backgroundPosition: '200% 0' },
                },
                pop: {
                    '0%': { transform: 'scale(1)' },
                    '40%': { transform: 'scale(1.25)' },
                    '100%': { transform: 'scale(1)' },
                },
                rise: {
                    '0%': { opacity: '0', transform: 'translateY(22px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                zoom: {
                    '0%': { transform: 'scale(1.06)' },
                    '100%': { transform: 'scale(1)' },
                },
                marquee: {
                    '0%': { transform: 'translateX(0)' },
                    '100%': { transform: 'translateX(-50%)' },
                },
            },
            animation: {
                'grow-y': 'grow-y 700ms cubic-bezier(0.16, 1, 0.3, 1) both',
                'grow-x': 'grow-x 700ms cubic-bezier(0.16, 1, 0.3, 1) both',
                'fade-up': 'fade-up 200ms ease-out both',
                'fade-in': 'fade-in 400ms ease-out both',
                'slide-in-right': 'slide-in-right 400ms cubic-bezier(0.16, 1, 0.3, 1) both',
                'slide-in-left': 'slide-in-left 400ms cubic-bezier(0.16, 1, 0.3, 1) both',
                'scale-in': 'scale-in 200ms cubic-bezier(0.16, 1, 0.3, 1) both',
                float: 'float 12s ease-in-out infinite',
                'gradient-x': 'gradient-x 8s ease infinite',
                shimmer: 'shimmer 1.5s linear infinite',
                pop: 'pop 400ms ease-out',
                marquee: 'marquee 40s linear infinite',
                'marquee-fast': 'marquee 26s linear infinite',
                rise: 'rise 800ms cubic-bezier(0.16, 1, 0.3, 1) both',
                zoom: 'zoom 6s ease-out both',
            },
        },
    },

    plugins: [forms],
};
