/** Almacén > Plan anual de adquisiciones > Solicitudes and Aprobar solicitudes: Buscar (docs/es/almacen/solicitudes-paa.md). */
import { PAGE_SIZES, formatMoney, mountScreen, page, useSearch } from "../../../stylebook/index.js";
import { opcionesDe } from "../PlanAdquisiciones/paa.js";
import { CERTIFICADO, ESTADOS, api, estadoDe, urlDe } from "./solicitud.js";

/** The keeper sees the requests of everyone; who asks, only their own. */
const { vigencia, vigencias, tipos, es_revisor: esRevisor } = page.screen;

const COLUMNAS = [
    { key: "number", label: "Número", align: "center", fit: true },
    { key: "date", label: "Fecha", format: "date", align: "center", fit: true },
    ...(esRevisor ? [{ key: "solicitante", label: "Solicitante" }] : []),
    { key: "type_name", label: "Tipo", align: "center", fit: true },
    { key: "plan_number", label: "PAA", align: "center", fit: true },
    { key: "plan_description", label: "Descripción del PAA", width: "24rem" },
    { key: "value", label: "Valor a certificar", align: "right", nowrap: true, fit: true },
    { key: "estado", label: "Estado", align: "center", nowrap: true, fit: true },
];

mountScreen({
    setup() {
        const busqueda = useSearch(api, { one: "la solicitud", many: "solicitudes con esos filtros", lists: ["vigencia", "tipo"], dateTo: "", start: { vigencia } });
        busqueda.run(busqueda.page);
        return {
            busqueda, PAGE_SIZES, COLUMNAS, CERTIFICADO, vigencias, estadoDe, tipos: opcionesDe(tipos),
            dinero: (valor) => formatMoney(Number(valor) || 0),
            abrir: ({ id }) => { window.location.href = urlDe(id); },
            titulo: esRevisor ? "Aprobar solicitudes del PAA" : "Buscar solicitudes del PAA",
            ejemplo: `Número, PAA, descripción${esRevisor ? " o solicitante" : ""}`,
            nota: esRevisor ? "Abra una solicitud con doble clic para aprobarla o devolverla." : "Abra una solicitud con doble clic. Puede cambiarla o anularla mientras no esté aprobada.",
        };
    },
    computed: {
        filas() {
            return this.busqueda.rows.map((fila) => ({ ...fila, date: fila.created_at.slice(0, 10), solicitante: fila.employee?.name || fila.requester }));
        },
        estados() {
            return this.busqueda.statuses(ESTADOS, "Todas");
        },
    },
    template: `
        <app-frame>
            <ui-search-page :title="titulo" icon="tasks" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'Solicitudes: ' + busqueda.total" :columns="COLUMNAS" :rows="filas" :current="busqueda.marked"
                :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #note><ui-alert tone="warning" hint>{{ nota }}</ui-alert></template>
                <template #filters>
                    <ui-select v-model="busqueda.filters.vigencia" label="Vigencia" :options="vigencias" @update:model-value="busqueda.run()" />
                    <ui-select v-model="busqueda.filters.tipo" label="Tipo" placeholder="Todos" :options="tipos" @update:model-value="busqueda.run()" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" :placeholder="ejemplo" />
                    <ui-segmented class="ui-span-auto" label="Estado" :model-value="busqueda.filters.estado" :options="estados" @update:model-value="busqueda.setStatus" />
                </template>
                <template #cell-value="{ row, value }">{{ row.type === CERTIFICADO ? dinero(value) : '—' }}</template>
                <template #cell-estado="{ row }"><ui-status v-bind="estadoDe(row)" /><span v-if="row.certificate_number" class="ui-secondary">Certificado {{ row.certificate_number }}</span></template>
            </ui-search-page>
        </app-frame>`,
});
