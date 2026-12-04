import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Token desain "Hutan" (DESIGN.md revisi 6): enam hijau dari referensi warna pemilik produk.
 *   ocean = hijau aksi (#235347 … #051F20), sun = mint/sage (#DAF1DE, #8EB69B), ink = netral kehijauan (teks #051F20),
 *   bloom = merah redup HANYA untuk error/bahaya. Jangan memakai palet Tailwind lain di view.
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
                sans: ['Archivo', 'ui-sans-serif', 'system-ui', ...defaultTheme.fontFamily.sans],
                display: ['Archivo', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            colors: {
                // Hijau aksi — 600 #235347 (link/aksen), 700 #163832, 800 #0B2B26, 900 #051F20 (tombol utama).
                ocean: {
                    50: '#EEF6F1', 100: '#DCEDE2', 200: '#B9D8C4', 300: '#8EB69B', 400: '#5E8F75',
                    500: '#3B6E5C', 600: '#235347', 700: '#163832', 800: '#0B2B26', 900: '#051F20',
                },
                // Mint & sage — permukaan hero/kartu. 200 #DAF1DE, 400 #8EB69B.
                sun: {
                    50: '#F3FAF4', 100: '#E8F6EB', 200: '#DAF1DE', 300: '#BFE0C8', 400: '#8EB69B',
                    500: '#6E987D', 600: '#557A62', 700: '#3F5D4A', 800: '#2B4134', 900: '#1A2A21',
                },
                // Merah redup — hanya error & aksi berbahaya.
                bloom: {
                    50: '#FBF1F0', 100: '#F6DEDC', 200: '#ECBDB9', 300: '#DD958F', 400: '#C96D66',
                    500: '#B0514A', 600: '#963F39', 700: '#7D312C', 800: '#622622', 900: '#4A1C19',
                },
                // Netral kehijauan; teks utama 900 = #051F20.
                ink: {
                    50: '#F6F8F6', 100: '#EEF2EF', 200: '#DDE4DF', 300: '#C5CEC8', 400: '#93A09A',
                    500: '#64716B', 600: '#4D5953', 700: '#36413D', 800: '#1E2B28', 900: '#051F20',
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
