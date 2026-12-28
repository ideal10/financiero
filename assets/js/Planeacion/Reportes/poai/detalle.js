/** <detalle-poai>: el modo detallado, con la clasificación completa en columnas y una fila por proyecto y meta. */
import { formatMoney } from "../../../stylebook/index.js";
import { filasPorMeta } from "./metas.js";

/**
 * El `width` de <ui-table> se encoge cuando la tabla no cabe, y las columnas
 * largas quedaban de una palabra por renglón. El título no se parte: con
 * espacios duros hasta ese ancho (unos 4 por rem), la columna no baja de ahí.
 */
const ancho = (titulo, rem) => titulo.padEnd(rem * 4, "\u00a0");

const columnas = (vigencia) => [
    { key: "linea", label: ancho("Línea estratégica", 10) },
    { key: "sector", label: ancho("Sector", 10) },
    { key: "programa", label: ancho("Programa", 12) },
    { key: "subprograma", label: ancho("Subprograma", 12) },
    { key: "producto", label: ancho("Producto", 12) },
    { key: "actividades", label: ancho("Actividades", 15) },
    { key: "indicador", label: ancho("Indicador de producto", 14) },
    { key: "unidad", label: "Unidad", align: "center" },
    { key: "bpin", label: "BPIN", align: "center", nowrap: true },
    { key: "objeto", label: ancho("Proyecto", 18) },
    { key: "meta", label: ancho("Meta", 18) },
    { key: "linea_base", label: "Línea base", align: "right", nowrap: true },
    { key: "cuatrienio", label: "Meta cuatrienio", align: "right", nowrap: true },
    { key: "programado", label: `Meta ${vigencia}`, align: "right", nowrap: true },
    { key: "dependencia", label: ancho("Dependencia responsable", 12) },
    { key: "fuentes", label: ancho("Fuentes", 18) },
    { key: "valores", label: "Valor fuente", align: "right", nowrap: true },
    { key: "total", label: "Total", format: "money" },
];

export const DetallePoai = {
    props: {
        proyectos: { type: Array, required: true },
        total: { type: Number, required: true },
        vigencia: { type: String, default: "" },
        loading: { type: Boolean, default: false },
        empty: { type: String, default: "" },
    },
    computed: {
        columnas() {
            return columnas(this.vigencia);
        },
        filas() {
            return filasPorMeta(this.proyectos);
        },
    },
    methods: { formatMoney },
    template: `
        <ui-table fill caption="POAI detallado" :columns="columnas" :rows="filas" :totals="{ valores: 'Total', total }" :loading="loading" :empty="empty">
            <template #cell-actividades="{ row }"><div v-for="(actividad, indice) in row.actividades" :key="indice">{{ actividad }}</div></template>
            <template #cell-fuentes="{ row }"><div v-for="(fuente, indice) in row.fuentes" :key="indice">{{ fuente.fuente }} - {{ fuente.nombre_fuente }} ({{ fuente.medio_pago }})</div></template>
            <template #cell-valores="{ row }"><div v-for="(fuente, indice) in row.fuentes" :key="indice">{{ fuente.fuente }}: {{ formatMoney(fuente.valor) }}</div></template>
            <template #cell-total="{ row }"><strong>{{ formatMoney(row.total) }}</strong></template>
        </ui-table>`,
};
