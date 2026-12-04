import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Token desain "Butik" (DESIGN.md revisi 5): palet referensi editorial fashion.
 *   ocean = petrol #285570 (aksi), sun = pasir #e3ded7 (permukaan/sorotan), ink = arang #333333 + kertas #faf7f6,
 *   bloom = karat redup (HANYA error/bahaya). Jangan memakai palet Tailwind lain di view.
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
                sans: ['Jost', 'ui-sans-serif', 'system-ui', ...defaultTheme.fontFamily.sans],
                display: ['"Bodoni Moda"', 'Georgia', 'ui-serif', 'serif'],
            },
            colors: {
                // Petrol — tombol, link, header atas, hero. 600 = warna merek #285570.
                ocean: {
                    50: '#EEF3F6', 100: '#D9E4EA', 200: '#B3C8D4', 300: '#85A5B7', 400: '#557F97',
                    500: '#3A6681', 600: '#285570', 700: '#1F455C', 800: '#183749', 900: '#122A38',
                },
                // Pasir — latar "foto" kartu, sorotan, potongan tiket. 200 = #e3ded7.
                sun: {
                    50: '#FAF7F6', 100: '#F2EFEB', 200: '#E3DED7', 300: '#D6CFC6', 400: '#C9C1B6',
                    500: '#A89E90', 600: '#8A8071', 700: '#6B6357', 800: '#4D473F', 900: '#33302B',
                },
                // Karat redup — hanya untuk error & aksi berbahaya.
                bloom: {
                    50: '#FBF2EF', 100: '#F5E0D9', 200: '#EBC0B3', 300: '#DC9A86', 400: '#C9765E',
                    500: '#B05A43', 600: '#964834', 700: '#7C3828', 800: '#622C20', 900: '#4A2118',
                },
                // Arang + abu batu + kertas. 50 = #faf7f6, 300 = #cbcac7, 900 = #333333.
                ink: {
                    50: '#FAF7F6', 100: '#F1EFEC', 200: '#DEDCD9', 300: '#CBCAC7', 400: '#9D9C99',
                    500: '#6E6D6A', 600: '#575654', 700: '#474645', 800: '#3B3B3B', 900: '#333333',
                },
            },
            // Sudut hampir siku seperti katalog butik; pil (rounded-full) tetap untuk avatar.
            borderRadius: {
                sm: '2px', DEFAULT: '2px', md: '3px', lg: '3px', xl: '4px', '2xl': '4px', '3xl': '6px',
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
