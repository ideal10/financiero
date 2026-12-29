/** <lineas-comprobante v-model :centros :editable>: the lines of the voucher, with how many they are, whether they balance and the window that writes them. */
import { cuadreDe, totalesDe } from "./linea.js";
import { TablaLineas } from "./tabla_lineas.js";
import { VentanaLinea } from "./ventana_linea.js";

export const LineasComprobante = {
    components: { TablaLineas, VentanaLinea },
    props: {
        modelValue: { type: Array, required: true },
        /** The active cost centers, as options. */
        centros: { type: Array, required: true },
        editable: { type: Boolean, default: false },
    },
    emits: ["update:modelValue"],
    data: () => ({ isAbierta: false, /** The one in the window; null for a new one. */ linea: null, /** The id of the line just added. */ agregada: null }),
    computed: {
        totales() {
            return totalesDe(this.modelValue);
        },
        cuadre() {
            return cuadreDe(this.totales.diferencia);
        },
    },
    methods: {
        abrir(linea = null) {
            Object.assign(this, { isAbierta: true, linea });
        },
        aplicar(datos) {
            if (this.linea) {
                this.$emit("update:modelValue", this.modelValue.map((linea) => (linea.id === datos.id ? datos : linea)));
            } else {
                this.agregada = datos.id;
                this.$emit("update:modelValue", [...this.modelValue, datos]);
            }
        },
        quitar({ id }) {
            this.$emit("update:modelValue", this.modelValue.filter((linea) => linea.id !== id));
        },
    },
    template: `
        <div class="ui-page__results">
            <h2 class="ui-page__title">Líneas: {{ modelValue.length }} <ui-badge v-if="modelValue.length" :tone="cuadre.tone" :label="cuadre.label" /></h2>
            <ui-button v-if="editable" icon="add" label="Agregar línea" @click="abrir()" />
        </div>
        <tabla-lineas :lineas="modelValue" :totales="totales" :editable="editable" :actual="agregada" @abrir="abrir" @quitar="quitar" />
        <ventana-linea v-model="isAbierta" :linea="linea" :centros="centros" :diferencia="totales.diferencia" @aplicar="aplicar" />`,
};
