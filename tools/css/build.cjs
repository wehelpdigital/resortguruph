/*
 * Builds public/css/rg-tailwind.css: the Tailwind 3.4.17 CSS the public pages used to get from the
 * play runtime (public/vendor/tailwind/tailwind-3.4.17-forms-typography.js), precompiled and minified.
 *
 * Run it through `php artisan rg:build-css` (or `npm run build:css` in the project root): that first
 * writes the HTML stored in the database (content blocks, blog posts, static pages, settings...) to
 * storage/app/tailwind-content/, which this script scans with the views and the PHP code.
 *
 * Same config as the runtime: theme from public/vendor/tailwind/rg-tailwind-config.js, plugins forms +
 * typography in that order, autoprefixer with remove:false. Output: the CSS file and
 * storage/app/tailwind-content/build-meta.json (class names in the CSS + Tailwind's class list), which
 * the artisan command turns into resources/tailwind/*.php for the TailwindFallback middleware.
 */
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const postcss = require('postcss');
const tailwindcss = require('tailwindcss');
const autoprefixer = require('autoprefixer');
const cssnano = require('cssnano');
const resolveConfig = require('tailwindcss/resolveConfig');
const { createContext } = require('tailwindcss/lib/lib/setupContextUtils');
const selectorParser = require('postcss-selector-parser');

const ROOT = path.resolve(__dirname, '../..');
const fwd = (p) => p.replace(/\\/g, '/');
const OUT_CSS = path.join(ROOT, 'public/css/rg-tailwind.css');
const CONTENT_DIR = path.join(ROOT, 'storage/app/tailwind-content');
const META = path.join(CONTENT_DIR, 'build-meta.json');

function loadTheme() {
    const code = fs.readFileSync(path.join(ROOT, 'public/vendor/tailwind/rg-tailwind-config.js'), 'utf8');
    const sandbox = { window: {} };
    vm.runInNewContext(code, sandbox);
    if (!sandbox.window.rgTailwindConfig) throw new Error('rg-tailwind-config.js did not set window.rgTailwindConfig');
    return JSON.parse(JSON.stringify(sandbox.window.rgTailwindConfig));
}

// Class names that are only ever built from parts at runtime, so no file contains them whole.
// partners/directory.blade.php: bg-{color}-500 and text-{color}-600 from RgPartner::typeMeta().
const PARTNER_COLORS = ['brand', 'emerald', 'amber', 'rose', 'orange', 'violet', 'sky', 'cyan', 'indigo', 'teal', 'slate'];
// BlockRenderer: 'grid-cols-' . $cols (1 to 3) in the image row of the partner/feature blocks.
const SAFELIST = [
    ...PARTNER_COLORS.flatMap((c) => [`bg-${c}-500`, `text-${c}-600`]),
    'grid-cols-1', 'grid-cols-2', 'grid-cols-3', 'grid-cols-4',
];

async function main() {
    if (!fs.existsSync(CONTENT_DIR)) {
        throw new Error('storage/app/tailwind-content is missing: run `php artisan rg:build-css` (it dumps the DB content first).');
    }
    const theme = loadTheme();
    const config = {
        ...theme,
        content: {
            files: [
                fwd(path.join(ROOT, 'resources/views/**/*.blade.php')),
                '!' + fwd(path.join(ROOT, 'resources/views/admin/**')),
                '!' + fwd(path.join(ROOT, 'resources/views/dashboard/**')),
                fwd(path.join(ROOT, 'app/**/*.php')),
                fwd(path.join(ROOT, 'config/**/*.php')),
                fwd(path.join(ROOT, 'database/data/**/*.json')),
                fwd(path.join(CONTENT_DIR, '*.txt')),
            ],
        },
        safelist: SAFELIST,
        plugins: [require('@tailwindcss/forms'), require('@tailwindcss/typography')],
    };

    const input = '@tailwind base;@tailwind components;@tailwind utilities;';
    const t0 = Date.now();
    const result = await postcss([
        tailwindcss(config),
        // the runtime bundle's autoprefixer data is from late 2024: these targets give the same prefixes
        // (-webkit-backdrop-filter for Safari 17 and older, -webkit-text-decoration-*)
        autoprefixer({ remove: false, overrideBrowserslist: 'defaults, safari >= 12, ios_saf >= 12' }),
        cssnano({ preset: 'default' }),
    ]).process(input, { from: undefined });
    const css = result.css;
    fs.mkdirSync(path.dirname(OUT_CSS), { recursive: true });
    fs.writeFileSync(OUT_CSS, css);

    // Every class name used in a selector of the built CSS.
    const classes = new Set();
    postcss.parse(css).walkRules((rule) => {
        try {
            selectorParser((sel) => sel.walkClasses((c) => { classes.add(c.value); })).processSync(rule.selector);
        } catch (e) { /* keyframe selectors etc. */ }
    });

    // Tailwind's full list of static class names for this config (used to tell utilities from
    // custom class names in markup the build has not seen).
    const ctx = createContext(resolveConfig(config));
    const classList = ctx.getClassList().map((c) => (Array.isArray(c) ? c[0] : c));

    fs.writeFileSync(META, JSON.stringify({ classes: [...classes].sort(), classList }));
    console.log(`rg-tailwind.css: ${(css.length / 1024).toFixed(1)} KB, ${classes.size} classes, ${classList.length} known utilities, ${Date.now() - t0} ms`);
}

main().catch((e) => { console.error(e); process.exit(1); });
