/**
 * Un formulario por pasos, como mixin: un solo paso a la vista, atrás siempre
 * se puede y adelante solo hasta el primer paso incompleto. Va con el indicador
 * `.pasos-proceso` y el pie `.pie-pasos` (copiar de
 * Vistas/Planeacion/Procesos/SolicitudProyecto/_formulario.php). La pantalla pone:
 *
 * - `requisitos`: [{paso, nombre, listo}], lo que hace falta para guardar;
 * - `resumenes`: lo que dice el indicador debajo del nombre de cada paso;
 * - `ref="cuerpo"` en lo que se desplaza;
 * - si lo necesita, el método `alAvanzar()`, antes de revisar lo que falta.
 */

/**
 * @param {{nombre: string, ayuda: string}[]} definicion  los pasos, con lo que se hace en cada uno
 */
export const pasosFormulario = (definicion) => ({
    data() {
        return {
            intPaso: 1,
            /** Hasta dónde ha llegado: solo esos pasos se marcan como hechos. */
            intPasoMaximo: 1,
            /** Lo que falta se dice al intentar avanzar, no antes. */
            isFaltaVisible: false,
        };
    },
    computed: {
        pasos() {
            return definicion.map((paso, indice) => ({
                numero: indice + 1,
                nombre: paso.nombre,
                resumen: this.resumenes[indice],
                hecho: indice + 1 < this.intPasoMaximo && this.faltantesDe(indice + 1).length === 0,
            }));
        },
        isUltimoPaso() {
            return this.intPaso === definicion.length;
        },
        strAyudaPaso() {
            return definicion[this.intPaso - 1].ayuda;
        },
        strFaltaPaso() {
            const faltantes = this.isFaltaVisible ? this.faltantesDe(this.intPaso) : [];
            return faltantes.length ? "Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") : "";
        },
    },
    methods: {
        faltantesDe(paso) {
            return this.requisitos.filter((requisito) => !requisito.listo && requisito.paso === paso);
        },

        irPaso(paso) {
            if (paso > this.intPaso) {
                this.alAvanzar?.();
            }
            const incompleto = definicion.findIndex((_, indice) => indice + 1 < paso && this.faltantesDe(indice + 1).length > 0) + 1;
            const destino = paso > this.intPaso && incompleto > 0 ? incompleto : paso;
            this.isFaltaVisible = destino < paso;
            this.mostrarPaso(destino);
        },

        mostrarPaso(paso) {
            if (paso !== this.intPaso) {
                this.intPaso = paso;
                this.intPasoMaximo = Math.max(this.intPasoMaximo, paso);
                this.$nextTick(() => this.$refs.cuerpo?.scrollTo(0, 0));
            }
        },

        /** Un documento ya guardado abre en el último paso, con todos hechos. */
        abrirEnRevisar() {
            this.intPaso = definicion.length;
            this.intPasoMaximo = definicion.length;
            this.isFaltaVisible = false;
        },
    },
});
