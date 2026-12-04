import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Token desain revisi 7 "Toko" (DESIGN.md): warna & huruf mengikuti referensi toko modern.
 *   ocean = hitam/zaitun gelap (tombol, teks aksi), sun = beige hangat (hero, area foto kartu, chip),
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
                // Hitam & zaitun gelap — tombol utama (900), judul baris kedua (600).
                ocean: {
                    50: '#F5F5F1', 100: '#E9E9E3', 200: '#CFCFC6', 300: '#A3A398', 400: '#7A7A70',
                    500: '#55554D', 600: '#3A3A36', 700: '#2E2E2B', 800: '#222220', 900: '#151515',
                },
                // Beige hangat — hero (200), area foto kartu (100), chip.
                sun: {
                    50: '#FBF9F6', 100: '#F5F1EB', 200: '#ECE5DB', 300: '#DED4C6', 400: '#C9BBA8',
                    500: '#B09F88', 600: '#8F7E68', 700: '#6E604E', 800: '#4F4538', 900: '#342D25',
                },
                // Merah redup — hanya error & aksi berbahaya.
                bloom: {
                    50: '#FBF1F0', 100: '#F6DEDC', 200: '#ECBDB9', 300: '#DD958F', 400: '#C96D66',
                    500: '#B0514A', 600: '#963F39', 700: '#7D312C', 800: '#622622', 900: '#4A1C19',
                },
                // Netral hangat; teks utama 900 = #151515, latar halaman 50.
                ink: {
                    50: '#FAFAF8', 100: '#F3F2EF', 200: '#E6E4E0', 300: '#D2CFCA', 400: '#A19E98',
                    500: '#6E6B66', 600: '#57544F', 700: '#403E3A', 800: '#2A2926', 900: '#151515',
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
            },
        },
    },

    plugins: [forms],
};
