import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    publicDir: false,
    plugins: [tailwindcss()],
    build: {
        outDir: 'public/public-build',
        emptyOutDir: true,
        rollupOptions: {
            input: {
                public: 'resources/css/public.css',
                'public-app': 'resources/js/public.js',
            },
            output: {
                entryFileNames: '[name].js',
                assetFileNames: '[name][extname]',
            },
        },
    },
});
