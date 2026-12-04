import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Token desain "tiket jastip" (DESIGN.md revisi 4 Des 2026): TIGA warna cerah + netral tinta.
 *   ocean = biru tiket (aksi), sun = kuning stiker (sorotan), bloom = merah muda (perhatian/bahaya), ink = netral.
 * Jangan memakai palet warna bawaan Tailwind lain (teal, violet, amber, …) di view.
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
                sans: ['Figtree', 'ui-sans-serif', 'system-ui', ...defaultTheme.fontFamily.sans],
                display: ['"Bricolage Grotesque"', 'Figtree', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            colors: {
                // Biru tiket — tombol, link, menu aktif. 600 = warna merek.
                ocean: {
                    50: '#EEF2FF', 100: '#DDE5FF', 200: '#BCCBFF', 300: '#90A9FF', 400: '#6283FF',
                    500: '#3F66FF', 600: '#2D5BFF', 700: '#1F44D0', 800: '#1B38A6', 900: '#182F82',
                },
                // Kuning stiker — sorotan & penanda waktu. 400 = warna merek (teks di atasnya: ink-900).
                sun: {
                    50: '#FFFBEB', 100: '#FFF3C2', 200: '#FFE68A', 300: '#FFD94F', 400: '#FFCB1F',
                    500: '#F2B400', 600: '#C99200', 700: '#8A5F00', 800: '#6B4900', 900: '#4D3400',
                },
                // Merah muda — perhatian, notifikasi, aksi berbahaya. 400 = warna merek.
                bloom: {
                    50: '#FFF0F6', 100: '#FFDCEA', 200: '#FFB8D4', 300: '#FF8CB8', 400: '#FF5C9A',
                    500: '#F03A80', 600: '#D42369', 700: '#B3185A', 800: '#8A1346', 900: '#640E33',
                },
                // Netral tinta (sedikit kebiruan agar serasi dengan biru tiket).
                ink: {
                    50: '#F6F7FB', 100: '#ECEDF4', 200: '#DCDEE9', 300: '#BDC0D3', 400: '#8D91AB',
                    500: '#646987', 600: '#4E5372', 700: '#3B3F5C', 800: '#2A2E4A', 900: '#1D2140',
                },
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
