import vue from '@vitejs/plugin-vue';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

/*
 * One file, assets/js/build/markdown-editor.js (committed), that defines
 * window.MarkdownEditor: the Vue 3 component of the publications screen
 * (Herramientas MIPG › Procesos › Publicaciones). Vue itself is not bundled:
 * the page loads the global Vue 3 build (footerAdmin with `vue` = 1).
 */
export default defineConfig({
    plugins: [vue()],
    define: { 'process.env.NODE_ENV': JSON.stringify('production') },
    build: {
        outDir: fileURLToPath(new URL('../../assets/js/build', import.meta.url)),
        emptyOutDir: false,
        lib: {
            entry: fileURLToPath(new URL('./main.js', import.meta.url)),
            name: 'MarkdownEditorBundle',
            formats: ['iife'],
            fileName: () => 'markdown-editor.js',
        },
        rollupOptions: {
            external: ['vue'],
            output: { globals: { vue: 'Vue' } },
        },
    },
});
