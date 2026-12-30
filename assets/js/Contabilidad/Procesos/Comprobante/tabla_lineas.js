/** <tabla-lineas :lineas :totales :editable :actual @abrir @quitar>: the lines, whose values are written in the table; a double click opens the rest. */
import { confirm, formatMoney } from "../../../stylebook/index.js";

const COLUMNAS = [
    { key: "cuenta", label: "Cuenta" },
    { key: "tercero", label: "Tercero" },
    { key: "nombreCentro", label: "Centro de costo" },
    { key: "detalle", label: "Detalle" },
    { key: "debito", label: "Débito", format: "money" },
    { key: "credito", label: "Crédito", format: "money" },
];

export const TablaLineas = {
    props: {
        lineas: { type: Array, required: true },
        totales: { type: Object, required: true },
        editable: { type: Boolean, default: false },
        /** The id of the line just added. */
        actual: { type: Number, default: null },
    },
    emits: ["abrir", "quitar"],
    data: () => ({ COLUMNAS }),
    methods: {
        /** Asks only when there is a value to lose. */
        async quitar(linea) {
            const valor = linea.debito || linea.credito;
            if (!valor || await confirm({ title: "¿Quitar la línea?", message: `${linea.cuenta.code} ${linea.cuenta.name}, por ${formatMoney(valor)}.`, tone: "danger", confirmText: "Quitar la línea" })) {
                this.$emit("quitar", linea);
            }
        },
    },
    template: `
        <ui-table fill :columns="COLUMNAS" :rows="lineas" :current="actual" empty="El comprobante no tiene líneas." :openable="editable" :removable="editable" remove-text="Quitar la línea" open-text="Doble clic para cambiar la línea"
            :totals="{ detalle: 'Total', debito: totales.debito, credito: totales.credito }" @open="$emit('abrir', $event)" @remove="quitar">
            <template #cell-cuenta="{ row }"><strong>{{ row.cuenta.code }}</strong><span class="ui-secondary">{{ row.cuenta.name }}</span></template>
            <template #cell-tercero="{ row }">{{ row.tercero.code }}<span class="ui-secondary">{{ row.tercero.name }}</span></template>
            <template v-if="editable" #cell-debito="{ row }"><ui-money-input v-model="row.debito" :aria-label="'Débito de la cuenta ' + row.cuenta.code" :negative="row.debito < 0" :disabled="Boolean(row.credito)" /></template>
            <template v-if="editable" #cell-credito="{ row }"><ui-money-input v-model="row.credito" :aria-label="'Crédito de la cuenta ' + row.cuenta.code" :negative="row.credito < 0" :disabled="Boolean(row.debito)" /></template>
        </ui-table>`,
};
