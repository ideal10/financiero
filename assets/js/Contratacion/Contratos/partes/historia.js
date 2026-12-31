/** <panel-historia :contrato :hoy>: la línea de tiempo y sus hechos en una tabla, con filtro por etapa. */
import { formatMoney, page } from "../../../stylebook/index.js";
import { LineaTiempo } from "../../comun/linea_tiempo.js";

const { computed, ref } = Vue;

export const PanelHistoria = {
    components: { LineaTiempo },
    props: { contrato: { type: Object, required: true }, hoy: { type: String, required: true } },
    setup(props) {
        const { etapas } = page.screen;
        const elegido = ref(-1);
        const etapa = ref("");
        const hechos = computed(() => props.contrato.hechos.map((hecho, posicion) => ({ ...hecho, id: posicion })));
        const cuantos = (clave) => hechos.value.filter((hecho) => hecho.etapa === clave).length;
        return {
            etapas, elegido, etapa,
            opciones: computed(() => [{ value: "", label: "Todas", count: hechos.value.length }, ...Object.entries(etapas).filter(([clave]) => cuantos(clave)).map(([value, label]) => ({ value, label, count: cuantos(value) }))]),
            filas: computed(() => hechos.value.filter((hecho) => !etapa.value || hecho.etapa === etapa.value)),
            columnas: [
                { key: "fecha", label: "Fecha", format: "date", align: "center", fit: true },
                { key: "etapa", label: "Etapa", fit: true, nowrap: true, format: (clave) => etapas[clave] },
                { key: "titulo", label: "Hecho", nowrap: true, fit: true },
                { key: "detalle", label: "Detalle" },
                { key: "valor", label: "Valor", align: "right", nowrap: true, format: (valor) => (valor === null ? "" : formatMoney(valor)) },
            ],
        };
    },
    template: `
        <div class="ui-page__column">
            <linea-tiempo v-model="elegido" :hechos="contrato.hechos" :etapas="etapas" :hoy="hoy" :inicio="contrato.inicio" :terminacion="contrato.terminacion" />
            <ui-panel title="Hechos" :count="filas.length">
                <ui-segmented v-model="etapa" label="Etapa" :options="opciones" />
                <ui-table :columns="columnas" :rows="filas" clickable :current="elegido < 0 ? null : elegido" max-height="28rem" @row-click="elegido = $event.id">
                    <template #cell-titulo="{ row, value }"><a v-if="row.enlace" class="ui-link" :href="row.enlace.url" target="_blank" @click.stop>{{ value }}</a><a v-else-if="row.archivo" class="ui-link" :href="row.archivo" target="_blank" @click.stop>{{ value }}</a><template v-else>{{ value }}</template><ui-badge v-if="row.previsto" tone="neutral" label="Previsto" /></template>
                </ui-table>
            </ui-panel>
        </div>`,
};
