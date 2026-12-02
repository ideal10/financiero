# `Librerias/vue/` — legacy directory, empty of libraries

Vue 2, Axios and the Vue 3 build that used to live here (and in
`Librerias/vue3/`) are now npm dependencies (`vue`, `axios`, `vue3` in
`package.json`) and are loaded from `node_modules/`. JS libraries that were
loaded from a CDN (Chart.js, its datalabels plugin, vue-multiselect,
vue-resource, sweetalert, html2pdf.js, Sortable, jQuery, the DataTables HTML5
button) are npm dependencies too.

jsPDF used to live here as well; it was dead code and was deleted. PDF
generation is done server-side with FPDF/TCPDF.
