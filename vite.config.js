import { resolve } from 'node:path';
import { defineConfig } from 'vite';

export default defineConfig({
    publicDir: false,
    build: {
        outDir: 'public',
        emptyOutDir: true,
        manifest: false,
        copyPublicDir: false,
        rollupOptions: {
            input: {
                'js/cookie-consent': resolve(import.meta.dirname, 'resources/js/cookie-consent.js'),
                'js/cookie-consent-filament': resolve(import.meta.dirname, 'resources/js/cookie-consent-filament.js'),
                'css/cookie-consent': resolve(import.meta.dirname, 'resources/sass/cookie-consent.scss'),
            },
            output: {
                entryFileNames: '[name].js',
                assetFileNames: '[name][extname]',
            },
        },
    },
});
