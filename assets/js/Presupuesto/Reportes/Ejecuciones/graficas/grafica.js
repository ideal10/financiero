/**
 * Una gráfica de Chart.js 2 (global `Chart`, cargado por la vista) como
 * componente de Vue 3: recibe la configuración que arma configuraciones.js
 * ({ tipo, datos, opciones }) y la vuelve a dibujar cuando cambia. Reemplaza
 * las veinte copias de componente por gráfica de la pantalla legacy.
 */
export const Grafica = {
    props: {
        config: { type: Object, required: true },
        alto: { type: Number, default: 300 },
    },
    template: `<div class="ejecucion-dependencia__lienzo" :style="{ height: alto + 'px' }"><canvas ref="lienzo"></canvas></div>`,
    mounted() {
        this.dibujar();
    },
    watch: {
        config() {
            this.dibujar();
        },
    },
    beforeUnmount() {
        this.instancia?.destroy();
    },
    methods: {
        dibujar() {
            this.instancia?.destroy();
            if (typeof Chart === "undefined" || !this.$refs.lienzo) {
                return;
            }
            // Chart.js escribe en los datos: se le pasa una copia, no el proxy de Vue. Las opciones llevan funciones y van tal cual.
            const opciones = Vue.toRaw(this.config.opciones ?? {});
            this.instancia = new Chart(this.$refs.lienzo.getContext("2d"), {
                type: this.config.tipo,
                data: JSON.parse(JSON.stringify(this.config.datos)),
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    legend: { position: "bottom" },
                    ...opciones,
                    plugins: { datalabels: { display: false }, ...(opciones.plugins ?? {}) },
                },
            });
        },
    },
};
