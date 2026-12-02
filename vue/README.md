# `vue/` — page scripts for the Vue pages

This directory holds the page-specific scripts of the Vue screens. It no
longer contains Vue itself: `vue.js` and `vue.min.js` (a vendored 2.6.11 copy)
were removed and every page now loads the npm-managed packages instead:

- Vue 2: `node_modules/vue/dist/vue.min.js` (or `vue.js`), package `vue`.
- Vue 3: `node_modules/vue3/dist/vue.global.js`, package `vue3`
  (an npm alias of `vue@3`, so both majors can coexist).

Pages that used to load both the vendored and the npm Vue now load it once.
