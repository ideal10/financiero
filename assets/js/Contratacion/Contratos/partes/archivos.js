/** <panel-archivos :archivos>: los PDF del contrato, de sus adiciones y de sus novedades, y un visor. */
import { formatDate } from "../../../stylebook/index.js";

const { ref } = Vue;

export const PanelArchivos = {
    props: { archivos: { type: Array, required: true } },
    setup: () => ({
        abierto: ref(null),
        COLUMNAS: [{ key: "etapa", label: "Etapa", fit: true, nowrap: true }, { key: "documento", label: "Documento" }, { key: "nombre", label: "Nombre" }, { key: "fecha", label: "Subido", align: "center", fit: true, nowrap: true, format: (fecha) => (fecha ? formatDate(fecha.slice(0, 10)) : "—") }, { key: "usuario", label: "Por" }],
    }),
    template: `
        <ui-panel title="Archivos" icon="attach" :count="archivos.length" description="Doble clic para verlo aquí. Los del registro se suben desde Registro de contratos; los de una novedad, al registrarla.">
            <ui-table :columns="COLUMNAS" :rows="archivos" row-key="archivo" openable open-text="Doble clic para ver el PDF" :row-disabled="(archivo) => !archivo.url" empty="Todavía no se ha adjuntado ningún archivo." @open="abierto = $event">
                <template #cell-nombre="{ row, value }">{{ value }}<span v-if="!row.url" class="ui-secondary">No está en el servidor</span></template>
            </ui-table>
            <ui-modal :model-value="Boolean(abierto)" :title="abierto?.nombre" size="full" @update:model-value="abierto = null">
                <iframe v-if="abierto" :src="abierto.url" :title="abierto.nombre" width="100%" height="700"></iframe>
                <template #footer><ui-button v-if="abierto" icon="external" :href="abierto.url" target="_blank">Abrir en otra pestaña</ui-button></template>
            </ui-modal>
        </ui-panel>`,
};
