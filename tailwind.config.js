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
                // See DESIGN.md › Colors.
                brand: {
                    DEFAULT: '#0B3D2E', // primary action, top bar, footer
                    deep: '#072A20', // hover on brand
                    soft: '#E7F0EC', // selected and hovered rows on white
                    mist: '#C7DCD2', // secondary text on brand
                },
                surface: '#FFFFFF', // page, cards, inputs
                tile: '#F5F6F5', // image, category and table-head tiles
                promo: '#FCF1E6', // hero band
                ink: '#111827', // text and prices
                muted: '#5F6B66', // secondary text and placeholders
                line: {
                    DEFAULT: '#E3E7E5', // hairlines
                    strong: '#D5DAD7',
                },
                control: '#7C8681', // input borders (3:1+ on white)
                rating: '#15803D', // stars
                warning: {
                    DEFAULT: '#92400E', // low stock, needs attention
                    soft: '#FEF3C7',
                },
                danger: '#B3261E', // errors only
                // Data marks (dashboard charts). 3:1+ on white.
                chart: '#1F7A5A',
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            outlineWidth: {
                focus: '3px',
            },
            boxShadow: {
                lift: '0 12px 24px -12px rgb(17 24 39 / 0.22)',
            },
            maxWidth: {
                page: '80rem',
            },
            // Motion tokens. See DESIGN.md › Motion.
            transitionTimingFunction: {
                ui: 'cubic-bezier(0.16, 1, 0.3, 1)',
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
