/**
 * <lineas-comprobante v-model :centros :editable>: the lines of the voucher,
 * with how many they are, whether they balance and the window that writes
 * them. With `digitable` the new ones are written in fields over the table,
 * and v-model:pendiente says that there is one not added yet.
 */
import { cuadreDe, totalesDe } from "./linea.js";
import { LineaNueva } from "./linea_nueva.js";
import { TablaLineas } from "./tabla_lineas.js";
import { VentanaLinea } from "./ventana_linea.js";

export const LineasComprobante = {
    components: { LineaNueva, TablaLineas, VentanaLinea },
    props: {
        modelValue: { type: Array, required: true },
        /** The active cost centers, as options. */
        centros: { type: Array, required: true },
        editable: { type: Boolean, default: false },
        digitable: { type: Boolean, default: false },
        pendiente: { type: Boolean, default: false },
    },
    emits: ["update:modelValue", "update:pendiente"],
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
        agregar(datos) {
            this.agregada = datos.id;
            this.$emit("update:modelValue", [...this.modelValue, datos]);
        },
        cambiar(datos) {
            this.$emit("update:modelValue", this.modelValue.map((linea) => (linea.id === datos.id ? datos : linea)));
        },
        quitar({ id }) {
            this.$emit("update:modelValue", this.modelValue.filter((linea) => linea.id !== id));
        },
    },
    template: `
        <linea-nueva v-if="digitable" :pendiente="pendiente" :centros="centros" :diferencia="totales.diferencia" @update:pendiente="$emit('update:pendiente', $event)" @aplicar="agregar" />
        <div class="ui-page__results">
            <h2 class="ui-page__title">Líneas: {{ modelValue.length }} <ui-badge v-if="modelValue.length" :tone="cuadre.tone" :label="cuadre.label" /></h2>
            <ui-button v-if="editable && !digitable" icon="add" label="Agregar línea" @click="abrir()" />
        </div>
        <tabla-lineas :lineas="modelValue" :totales="totales" :editable="editable" :actual="agregada" @abrir="abrir" @quitar="quitar" />
        <ventana-linea v-model="isAbierta" :linea="linea" :centros="centros" :diferencia="totales.diferencia" @aplicar="linea ? cambiar($event) : agregar($event)" />`,
};
