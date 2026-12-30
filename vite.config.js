import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

/**
 * Local browsers open the Herd host from APP_URL.
 * A phone on the same Wi-Fi needs VITE_DEV_HOST set to this computer's LAN address,
 * because emcainvitation.test does not resolve there.
 */
const devHost = (env) => {
    const fromEnv = env.VITE_DEV_HOST?.trim();

    if (fromEnv) {
        return fromEnv;
    }

    try {
        return new URL(env.APP_URL || 'https://emcainvitation.test').hostname;
    } catch {
        return 'localhost';
    }
};

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const host = devHost(env);

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/emca-swal.js'],
                refresh: true,
            }),
            tailwindcss(),
        ],
        server: {
            host: true,
            port: 5173,
            strictPort: true,
            origin: `https://${host}:5173`,
            hmr: {
                host,
            },
            watch: {
                // Street data is over 170,000 files; watching it stalls the dev server.
                ignored: ['**/storage/framework/views/**', '**/public/data/**'],
            },
        },
    };
});
