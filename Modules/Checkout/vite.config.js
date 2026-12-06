import {defineConfig} from 'vite';
import laravel from 'laravel-vite-plugin';
import path from 'path';

export default defineConfig({
    build: {
        outDir: '../../public/build-checkout',
        emptyOutDir: true,
        manifest: true,
    },
    resolve: {
        alias: {
            '@layouts': path.resolve(__dirname, '../../resources/js/frontend/layouts'),
            '@components': path.resolve(__dirname, '../../resources/js/frontend/components'),
            '@composables': path.resolve(__dirname, '../../resources/js/frontend/composables'),
            '@pages': path.resolve(__dirname, '../../resources/js/frontend/pages'),
            '@stores': path.resolve(__dirname, '../../resources/js/frontend/stores'),
            '@plugins': path.resolve(__dirname, '../../resources/js/frontend/plugins'),
            '@utils': path.resolve(__dirname, '../../resources/js/frontend/utils'),
        },
    },
    plugins: [
        laravel({
            publicDirectory: '../../public',
            buildDirectory: 'build-checkout',
            input: [
                __dirname + '/resources/assets/sass/app.scss',
                __dirname + '/resources/assets/js/app.js'
            ],
            refresh: true,
        }),
    ],
});
// Scen all resources for assets file. Return array
//function getFilePaths(dir) {
//    const filePaths = [];
//
//    function walkDirectory(currentPath) {
//        const files = readdirSync(currentPath);
//        for (const file of files) {
//            const filePath = join(currentPath, file);
//            const stats = statSync(filePath);
//            if (stats.isFile() && !file.startsWith('.')) {
//                const relativePath = 'Modules/Checkout/'+relative(__dirname, filePath);
//                filePaths.push(relativePath);
//            } else if (stats.isDirectory()) {
//                walkDirectory(filePath);
//            }
//        }
//    }
//
//    walkDirectory(dir);
//    return filePaths;
//}

//const __filename = fileURLToPath(import.meta.url);
//const __dirname = dirname(__filename);

//const assetsDir = join(__dirname, 'resources/assets');
//export const paths = getFilePaths(assetsDir);


//export const paths = [
//    'Modules/Checkout/resources/assets/sass/app.scss',
//    'Modules/Checkout/resources/assets/js/app.js',
//];
