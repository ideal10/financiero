/**
 * <seccion-sgp :sgp :filtros :total :cargando @filtrar @abrir="contrato">: los
 * contratos que se pagan con el SGP y cuánto pone cada fuente. Sus tres filtros
 * se escriben en los de la pantalla (`filtros`), que consulta con @filtrar.
 */
import { page } from "../../stylebook/index.js";
import { porciento, recortar, situacionDe } from "../comun/contratos.js";
import { columnasDe, opcionesDeAlertas, parte } from "./comun.js";

const { computed } = Vue;
const { cifras_sgp, listas } = page.screen;
const CIFRAS = columnasDe(cifras_sgp);

export const SeccionSgp = {
    props: { sgp: { type: Object, required: true }, filtros: { type: Object, required: true }, total: { type: Number, required: true }, cargando: { type: Boolean, default: false } },
    emits: ["abrir", "filtrar"],
    setup: (props) => ({
        listas, parte, porciento, situacionDe,
        alertas: computed(() => opcionesDeAlertas(props.sgp.alertas, props.filtros.alerta_sgp)),
        fuentes: ({ fuentes }) => fuentes,
        PARTICIPACIONES: [{ key: "nombre", label: "Participación y fuente" }, { key: "recurso", label: "Recurso", nowrap: true, fit: true }, { key: "contratos", label: "Contratos", align: "center", fit: true }, ...CIFRAS.map((columna) => ({ ...columna, sortable: false }))],
        CONTRATOS: [
            { key: "numero", label: "Contrato", align: "center", nowrap: true, fit: true, sortable: true },
            { key: "contratista", label: "Contratista", sortable: true, width: "15rem" },
            { key: "objeto", label: "Objeto y fuentes", width: "24rem", format: (objeto) => recortar(objeto, 70) },
            { key: "estado", label: "Estado", align: "center", nowrap: true, fit: true },
            { key: "parte", label: "% SGP", align: "right", nowrap: true, fit: true, sortable: true, title: "Qué parte de lo comprometido en el contrato es del SGP" },
            ...columnasDe(cifras_sgp, ["compromiso", "obligacion", "saldo", "pago"]),
            { key: "alertas", label: "Por revisar", align: "center", fit: true },
        ],
    }),
    template: `
        <div class="ui-page__body"><div class="ui-page__column">
            <ui-form-row>
                <ui-combobox v-model="filtros.participacion" label="Participación" multiple clearable :max-tags="1" placeholder="Todas" :options="listas.participacion" @update:model-value="$emit('filtrar')" />
                <ui-combobox v-model="filtros.recurso" label="Recurso" multiple clearable :max-tags="1" placeholder="Todos" :options="listas.recurso" @update:model-value="$emit('filtrar')" />
                <ui-combobox v-model="filtros.alerta_sgp" label="Por revisar en el SGP" multiple clearable :max-tags="1" placeholder="Todo" :options="alertas" @update:model-value="$emit('filtrar')" />
            </ui-form-row>
            <div class="ui-stats">
                <ui-stat label="Contratos con SGP" :value="sgp.contratos.length" format="number" :decimals="0" :note="'de ' + total + ' en el reporte'" />
                <ui-stat label="Comprometido SGP" :value="sgp.totales.compromiso" format="money" />
                <ui-stat label="Ejecutado SGP" :value="sgp.totales.obligacion" format="money" :note="porciento(parte(sgp.totales.obligacion, sgp.totales.compromiso)) + ' de lo comprometido'" />
                <ui-stat label="Por ejecutar" :value="sgp.totales.saldo" format="money" />
                <ui-stat label="Pagado SGP" :value="sgp.totales.pago" format="money" />
            </div>
            <ui-alert v-if="sgp.sin_rp" tone="info" :message="sgp.sin_rp + (sgp.sin_rp === 1 ? ' contrato no tiene RP: no se sabe con qué fuente se paga y no sale aquí.' : ' contratos no tienen RP: no se sabe con qué fuente se pagan y no salen aquí.')" />
            <ui-panel v-if="sgp.participaciones.length" title="Por participación y fuente" description="Un contrato con dos fuentes cuenta en las dos" flush>
                <ui-table row-key="codigo" :columns="PARTICIPACIONES" :rows="sgp.participaciones" :details="fuentes" :totals="{ nombre: 'Total', ...sgp.totales }">
                    <template #cell-nombre="{ value }"><strong>{{ value }}</strong></template>
                    <template #detail-nombre="{ row, value }">{{ row.codigo }} {{ value }}</template>
                </ui-table>
            </ui-panel>
            <ui-panel title="Contratos" :count="sgp.contratos.length" flush>
                <ui-table caption="Contratos con recursos del SGP" :columns="CONTRATOS" :rows="sgp.contratos" :details="fuentes" :loading="cargando" client-sort max-height="36rem" openable open-text="Doble clic para ver sus registros, RP y pagos"
                    :totals="{ contratista: 'Total', ...sgp.totales }" empty="Ningún contrato con recursos del SGP cumple los filtros." @open="$emit('abrir', $event)">
                    <template #cell-contratista="{ row, value }">{{ value || 'No está en terceros' }}<span class="ui-secondary">{{ row.documento }}</span></template>
                    <template #cell-estado="{ value }"><ui-status v-if="value" v-bind="situacionDe(value)" /></template>
                    <template #cell-parte="{ value }">{{ porciento(value) }}</template>
                    <template #cell-alertas="{ value }"><ui-tooltip v-if="value.length" :text="value.join(', ')"><ui-badge tone="warning" :label="String(value.length)" /></ui-tooltip><template v-else>—</template></template>
                    <template #detail-objeto="{ row }">{{ row.participacion }} · {{ row.codigo }} {{ row.nombre }}</template>
                    <template #detail-parte></template>
                </ui-table>
            </ui-panel>
        </div></div>`,
};
