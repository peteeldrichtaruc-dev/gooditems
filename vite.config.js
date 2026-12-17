import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/app.ts',
                // The sharing image: not used by any page script, so it's listed
                // here to get a hashed file the server can link
                // (App\Support\PageMeta::defaultImage).
                'resources/images/brand/generated/gooditems-social.png',
            ],
            ssr: 'resources/js/ssr.ts',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
});
