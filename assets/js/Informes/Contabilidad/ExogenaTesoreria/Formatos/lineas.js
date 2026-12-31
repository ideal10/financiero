/** Las líneas de un documento, con el código de cada una, que es lo único que se escribe. */
import { sumOf, useRowBlocks } from "../../../../stylebook/index.js";
import { cuantos } from "../../../../Contabilidad/Reportes/comun/reporte.js";
import { conTipo } from "./formato.js";

const { computed } = Vue;

const corta = (key, label) => ({ key, label, align: "center", nowrap: true, fit: true });
const valor = (key, label) => ({ key, label, format: "money", fit: true });

const COLUMNAS = [
    { key: "codigo", label: "Código", align: "center", width: "7rem" },
    corta("egreso", "Egreso"),
    ...(conTipo ? [corta("tipo", "Tipo")] : []),
    corta("orden", "Orden"),
    { key: "tercero", label: "Documento", nowrap: true, fit: true },
    { key: "nombre", label: "Tercero" },
    { key: "fecha", label: "Fecha", format: "date", fit: true },
    valor("valor", "Valor"), valor("retefte", "Retención en la fuente"), valor("reteiva", "ReteIVA"),
    { key: "descripcion", label: "Descripción" },
    corta("estado", "Estado"),
];

export const LineasDocumento = {
    props: {
        /** Las del servidor; su `indice` dice cuál es su código en `conceptos`. */
        filas: { type: Array, required: true },
        /** El código de cada línea; se escribe en él. */
        conceptos: { type: Array, required: true },
        /** Los que puede tener una línea: [{code, name}]. */
        codigos: { type: Array, required: true },
        editable: { type: Boolean, default: false },
        loading: { type: Boolean, default: false },
        empty: { type: String, default: "" },
        error: { type: String, default: "" },
    },
    setup(props) {
        const { visible: visibles, showMore: mostrarMas } = useRowBlocks(() => props.filas);
        const suma = (clave) => sumOf(props.filas.map((fila) => ({ value: fila[clave] })));

        return {
            COLUMNAS, visibles, mostrarMas,
            cantidad: computed(() => cuantos(props.filas.length, "línea", "líneas")),
            totales: computed(() => (props.filas.length ? { nombre: "Totales", valor: suma("valor"), retefte: suma("retefte"), reteiva: suma("reteiva") } : null)),
        };
    },
    template: `
        <ui-panel title="Líneas" :description="cantidad">
            <ui-alert v-if="error" tone="danger">{{ error }}</ui-alert>
            <datalist id="codigos-internos"><option v-for="{ code, name } in codigos" :key="code" :value="code">{{ name }}</option></datalist>
            <ui-table caption="Líneas del documento" row-key="indice" max-height="60vh" :columns="COLUMNAS" :rows="visibles" :totals="totales" :loading="loading" :empty="empty" @end="mostrarMas">
                <template #cell-codigo="{ row }">
                    <ui-input v-if="editable" v-model="conceptos[row.indice]" size="sm" maxlength="5" list="codigos-internos" autocomplete="off" :aria-label="'Código de la línea ' + (row.indice + 1)" />
                    <template v-else>{{ conceptos[row.indice] }}</template>
                </template>
            </ui-table>
        </ui-panel>`,
};
