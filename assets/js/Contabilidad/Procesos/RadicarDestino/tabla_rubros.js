/** <tabla-rubros :rubros :columnas :listo :empty>: the budget lines, with their classifiers; `columnas` are the ones of each tab, drawn by `cell-…` slots. */
import { totalDe } from "./radicado.js";

const RUBRO = [
    { key: "cuenta", label: "Rubro", secondary: "nombre_cuenta" },
    { key: "fuente", label: "Fuente", secondary: "nombre_fuente" },
    { key: "seccion_presupuestal", label: "Dependencia", secondary: "nombre_seccion_presupuestal" },
    { key: "productoservicio", label: "Producto", title: "Producto o servicio", secondary: "nombre_productoservicio" },
    { key: "indicador_producto", label: "Indicador", title: "Indicador de producto", secondary: "nombre_indicador" },
    { key: "codigo_vigenciag", label: "Vig. del gasto", secondary: "nombre_vigenciag" },
    { key: "medio_pago", label: "Medio", title: "Medio de pago", align: "center", fit: true },
    { key: "valor", label: "Valor", format: "money", fit: true },
];

export const TablaRubros = {
    props: {
        rubros: { type: Array, required: true },
        columnas: { type: Array, required: true },
        /** (rubro) => whether it lacks nothing; without it no row is marked. */
        listo: { type: Function, default: null },
        empty: { type: String, default: "" },
    },
    computed: {
        todas() {
            return [...RUBRO, ...this.columnas];
        },
        totales() {
            return { medio_pago: "Total", valor: totalDe(this.rubros) };
        },
    },
    methods: {
        tono(rubro) {
            return this.listo && !this.listo(rubro) ? "danger" : "";
        },
    },
    template: `
        <ui-table :columns="todas" :rows="rubros" :empty="empty" :row-tone="tono" :totals="totales">
            <template #cell-cuenta="{ row }"><strong>{{ row.cuenta }}</strong><span class="ui-secondary">{{ row.nombre_cuenta }}</span><span v-if="row.bpim" class="ui-secondary">BPIM {{ row.bpim }}</span></template>
            <template #cell-indicador_producto="{ row }">{{ row.indicador_producto }}<span class="ui-secondary">{{ row.nombre_indicador }}</span><span v-if="row.codigo_sector" class="ui-secondary">Sector {{ row.codigo_sector }}{{ row.nombre_sector ? ' - ' + row.nombre_sector : '' }}</span></template>
            <template v-for="{ key } in columnas" #[\`cell-\${key}\`]="cell"><slot :name="'cell-' + key" v-bind="cell" /></template>
        </ui-table>`,
};
