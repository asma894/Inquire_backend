import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // ─── DARK MODE ──────────────────────────────────────────────────────────────
    darkMode: 'class',

    // ─── CONTENT ────────────────────────────────────────────────────────────────
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    // ─── THEME ──────────────────────────────────────────────────────────────────
    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // ── Brand: deep electric blue ──────────────────────────────
                brand: {
                    25:  '#EEF2FF',
                    50:  '#E0E7FF',
                    100: '#C7D2FE',
                    200: '#A5B4FC',
                    300: '#818CF8',
                    400: '#6366F1',
                    500: '#4F46E5',
                    600: '#4338CA',
                    700: '#3730A3',
                    800: '#312E81',
                    900: '#1E1B4B',
                    950: '#0F0E2E',
                },
                // ── Gray: standard light scale (Tailwind default) ──────────
                // These are used for light mode — dark mode uses dark: variants
                gray: {
                    50:  '#F9FAFB',
                    100: '#F3F4F6',
                    200: '#E5E7EB',
                    300: '#D1D5DB',
                    400: '#9CA3AF',
                    500: '#6B7280',
                    600: '#4B5563',
                    700: '#374151',
                    800: '#1F2937',
                    900: '#111827',
                    950: '#030712',
                },
                dark: {
                    900: '#0D1117',
                },
            },
            zIndex: {
                1:       '1',
                99999:   '99999',
                999990:  '999990',
            },
            fontSize: {
                'theme-xs':   ['0.75rem',  { lineHeight: '1rem' }],
                'theme-sm':   ['0.875rem', { lineHeight: '1.25rem' }],
                'theme-base': ['1rem',     { lineHeight: '1.5rem' }],
                'theme-xl':   ['1.125rem', { lineHeight: '1.75rem' }],
                'title-sm':   ['1.25rem',  { lineHeight: '1.75rem', fontWeight: '600' }],
                'title-md':   ['1.5rem',   { lineHeight: '2rem',    fontWeight: '600' }],
                'title-2xl':  ['2rem',     { lineHeight: '2.5rem',  fontWeight: '700' }],
            },
            boxShadow: {
                'theme-xs': '0px 1px 2px 0px rgba(0, 0, 0, 0.05)',
                'theme-sm': '0px 1px 3px 0px rgba(0, 0, 0, 0.1), 0px 1px 2px -1px rgba(0, 0, 0, 0.1)',
                'theme-md': '0px 4px 6px -1px rgba(0, 0, 0, 0.1), 0px 2px 4px -2px rgba(0, 0, 0, 0.1)',
                'neon':     '0 0 20px rgba(79, 70, 229, 0.4), 0 0 40px rgba(79, 70, 229, 0.1)',
            },
        },
    },

    // ─── PLUGINS ────────────────────────────────────────────────────────────────
    plugins: [
        forms,
    ],
};