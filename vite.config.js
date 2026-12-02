import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/passkeys.js',
            ],
            refresh: true,
            fonts: [
                bunny('Noto Sans', {
                    weights: [400, 500, 600, 700],
                }),
                bunny('Rozha One', {
                    weights: [400],
                }),
                // Scripts of every community's language. Each @font-face has a unicode-range,
                // so a browser only downloads a script's font when the page uses it.
                ...Object.entries({ Bengali: 'bengali', Devanagari: 'devanagari', Gujarati: 'gujarati', Gurmukhi: 'gurmukhi', Sinhala: 'sinhala', Tamil: 'tamil', Telugu: 'telugu' })
                    .map(([script, subset]) => bunny(`Noto Sans ${script}`, { weights: [400, 600], subsets: [subset] })),
                bunny('Noto Nastaliq Urdu', {
                    weights: [400, 700],
                    subsets: ['arabic'],
                }),
            ],
        }),
        tailwindcss(),
    ]),
    server: {
        cors: true,
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/storage/framework/views/**',
                '**/vendor/**',
            ],
        },
    },
});
