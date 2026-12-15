import forms from '@tailwindcss/forms';
import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.ts',
    ],

    theme: {
        extend: {
            colors: {
                // Sunday market palette. See DESIGN.md.
                kraft: {
                    DEFAULT: '#C9A36B', // page ground
                    deep: '#A9824A', // dividers on kraft
                    ink: '#3F311C', // secondary text on kraft
                },
                tarp: {
                    DEFAULT: '#1D4E89', // awning, header, footer, seller band
                    deep: '#163C6A', // hover on tarp
                    soft: '#D5E0EE', // text-adjacent tint on tarp
                },
                sun: {
                    DEFAULT: '#F2C230', // primary action
                    deep: '#D9A916', // primary action hover
                },
                board: {
                    DEFAULT: '#FBF8F1', // price-tag boards, inputs
                    muted: '#6D6658', // secondary text, placeholders on board
                    line: '#E4DCCB', // hairlines inside a board
                },
                ink: '#1B1B1B',
                // Data marks on board (dashboard charts). Tarp lightened into the
                // chart lightness band; 3:1+ on board. See DESIGN.md › Charts.
                chart: '#2F64A8',
                price: '#B3261E',
            },
            fontFamily: {
                sans: ['Barlow', ...defaultTheme.fontFamily.sans],
                sign: ['"Barlow Condensed"', 'Barlow', ...defaultTheme.fontFamily.sans],
            },
            lineHeight: {
                sign: '0.95',
            },
            letterSpacing: {
                sign: '0.01em',
                label: '0.08em',
            },
            outlineWidth: {
                focus: '3px',
            },
            boxShadow: {
                lift: '0 8px 20px -8px rgb(27 27 27 / 0.45)',
            },
            maxWidth: {
                market: '80rem',
            },
            // Motion tokens. See DESIGN.md › Motion.
            transitionTimingFunction: {
                market: 'cubic-bezier(0.16, 1, 0.3, 1)',
            },
            transitionDuration: {
                feedback: '150ms',
                state: '200ms',
                reveal: '320ms',
            },
        },
    },

    plugins: [forms],
};
