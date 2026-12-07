/*
 * Tailwind design tokens for the public site: the ONE copy of the config.
 *
 * - The precompiled stylesheet (public/css/rg-tailwind.css) is built from it by
 *   `php artisan rg:build-css` (tools/css/build.cjs reads this file).
 * - The play runtime (live editor, ?_lt=, and the safety net for markup the
 *   build has not seen) loads it right after tailwind-3.4.17-forms-typography.js.
 *
 * Change a colour here, then run `php artisan rg:build-css` and commit both files.
 *
 * "brand"/"blue" is a deeper ocean blue that still sits on the logo's #2980b9
 * hue; "coral" is the primary call to action; "sun" is the warm highlight;
 * "ink" the dark surfaces.
 */
window.rgTailwindConfig = {
    theme: {
        extend: {
            colors: {
                brand: { 50: '#eef6fb', 100: '#d6eaf5', 200: '#afd5ec', 300: '#7bb9de', 400: '#4499cc', 500: '#217db6', 600: '#13669c', 700: '#11527f', 800: '#13466a', 900: '#153b59', 950: '#0c2438' },
                blue:  { 50: '#eef6fb', 100: '#d6eaf5', 200: '#afd5ec', 300: '#7bb9de', 400: '#4499cc', 500: '#217db6', 600: '#13669c', 700: '#11527f', 800: '#13466a', 900: '#153b59', 950: '#0c2438' },
                rose:  { 50: '#f9ebea', 100: '#f2d7d5', 200: '#e6b0aa', 300: '#d98880', 400: '#cd6155', 500: '#e74c3c', 600: '#c0392b', 700: '#a93226', 800: '#922b21', 900: '#7b241c' },
                coral: { 50: '#fff3ef', 100: '#ffe3da', 200: '#ffc4b1', 300: '#ff9c7f', 400: '#f87a56', 500: '#ef5b3a', 600: '#d9432a', 700: '#b33421', 800: '#8f2c1f', 900: '#73281e' },
                sun:   { 50: '#fff9eb', 100: '#ffefc6', 200: '#ffdd88', 300: '#ffc74a', 400: '#f5a524', 500: '#e08a0b', 600: '#c26a06', 700: '#9a4b09', 800: '#7d3b0f', 900: '#673110' },
                sand:  { 50: '#fdfbf7', 100: '#faf5ec', 200: '#f3e9d6' },
                ink:   { 700: '#1c3249', 800: '#13263a', 900: '#0b1b2b', 950: '#07121d' },
            },
            fontFamily: {
                sans: ['Inter', 'ui-sans-serif', 'system-ui'],
                display: ['"Plus Jakarta Sans"', 'Inter', 'ui-sans-serif', 'system-ui'],
            }
        }
    }
};
if (window.tailwind) { window.tailwind.config = window.rgTailwindConfig; }
