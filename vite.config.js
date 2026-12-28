import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { fontsource } from 'laravel-vite-plugin/fonts';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

// Family => weights that exist. The same families are in config/brand.php, where the super admin chooses from.
// The build copies the files, so no page waits for another company's server.
const everyWeight = [400, 500, 600, 700];
const families = {
    'DM Sans': everyWeight,
    'El Messiri': everyWeight,
    Marcellus: [400],
    'Bona Nova': [400, 700],
    'Albert Sans': everyWeight,
    'Hanken Grotesk': everyWeight,
    Mulish: everyWeight,
    'Playfair Display': everyWeight,
    'Cormorant Garamond': everyWeight,
    Lora: everyWeight,
    'Libre Baskerville': everyWeight,
    Figtree: everyWeight,
    Inter: everyWeight,
    'Nunito Sans': everyWeight,
    Poppins: everyWeight,
};

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/site.js', 'resources/js/app.jsx'],
            refresh: true,
            fonts: Object.entries(families).map(([family, weights]) =>
                fontsource(family, { weights, subsets: ['latin', 'latin-ext'], preload: false, optimizedFallbacks: false }),
            ),
        }),
        react(),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
