/** Contratación > Seguimiento de contratos: Buscar (docs/es/contratacion/seguimiento.md). */
import { PAGE_SIZES, mountScreen, page, useSearch } from "../../stylebook/index.js";
import { api, diasTexto, fecha, opcionesDe, porciento, recortar, situacionDe } from "../comun/contratos.js";

const { listas, situaciones, clases } = page.screen;

/** Completo sale al abrir el contrato. */
const LARGO_OBJETO = 130;

const COLUMNAS = [
    { key: "numero", label: "Contrato", align: "center", nowrap: true, fit: true },
    { key: "contratista", label: "Contratista", width: "16rem" },
    { key: "objeto", label: "Objeto", width: "24rem", format: (objeto) => recortar(objeto, LARGO_OBJETO) },
    { key: "supervisor", label: "Supervisor" },
    { key: "terminacion", label: "Terminación", format: "date", align: "center", fit: true },
    { key: "situacion", label: "Situación", align: "center", nowrap: true, fit: true },
    { key: "total", label: "Valor total", format: "money" },
    { key: "ejecutado", label: "Ejecutado", align: "right", nowrap: true, fit: true },
    { key: "alertas", label: "Por revisar", align: "center", fit: true },
];

mountScreen({
    setup() {
        const busqueda = useSearch(api, { one: "el contrato", many: "contratos con esos filtros", numbers: ["cdp", "rp"], lists: ["clase", "tipo", "modalidad", "supervisor", "dependencia", "alerta"], dateTo: "", start: { clase: "contratos" } });
        busqueda.run(busqueda.page);
        return {
            busqueda, PAGE_SIZES, COLUMNAS, listas, situacionDe, diasTexto, fecha, porciento, clases: opcionesDe(clases),
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
        };
    },
    computed: {
        estados() {
            return this.busqueda.statuses(situaciones, "Todas");
        },
    },
    methods: {
        hacer(accion) {
            this.busqueda.exportAs(accion);
        },
    },
    template: `
        <app-frame @action="hacer">
            <ui-search-page title="Buscar contratos" icon="contract" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'Contratos: ' + busqueda.total" :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked"
                :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #note><ui-alert tone="warning" hint>Abra un contrato con doble clic para ver su hoja de vida: su historia, sus pagos, sus archivos y su plan de desarrollo.</ui-alert></template>
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Número de contrato" type="search" inputmode="numeric" placeholder="Número exacto" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" placeholder="Contratista, objeto, supervisor o SECOP" />
                    <ui-input v-model="busqueda.filters.cdp" label="CDP" type="search" inputmode="numeric" />
                    <ui-input v-model="busqueda.filters.rp" label="RP" type="search" inputmode="numeric" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Valor exacto" />
                    <period-field v-model:from="busqueda.filters.fecha_inicial" v-model:to="busqueda.filters.fecha_final" class="ui-span-3" label="Fecha del registro" :disabled="busqueda.isAnyDate" />
                    <ui-select v-model="busqueda.filters.clase" label="Clase" :options="clases" @update:model-value="busqueda.run()" />
                    <ui-select v-model="busqueda.filters.tipo" label="Tipo" placeholder="Todos" :options="listas.tipo" @update:model-value="busqueda.run()" />
                    <ui-select v-model="busqueda.filters.modalidad" label="Modalidad" placeholder="Todas" :options="listas.modalidad" @update:model-value="busqueda.run()" />
                    <ui-select v-model="busqueda.filters.supervisor" label="Supervisor" placeholder="Todos" :options="listas.supervisor" @update:model-value="busqueda.run()" />
                    <ui-select v-model="busqueda.filters.dependencia" label="Dependencia" placeholder="Todas" :options="listas.dependencia" @update:model-value="busqueda.run()" />
                    <ui-select v-model="busqueda.filters.alerta" label="Por revisar" placeholder="Cualquiera" :options="listas.alerta" @update:model-value="busqueda.run()" />
                    <ui-segmented class="ui-span-full" label="Situación" :model-value="busqueda.filters.estado" :options="estados" @update:model-value="busqueda.setStatus" />
                </template>
                <template #cell-contratista="{ row }">{{ row.contratista }}<span class="ui-secondary">{{ row.documento }}</span></template>
                <template #cell-terminacion="{ row, value }">{{ fecha(value) }}<span v-if="['en_ejecucion', 'por_vencer', 'sin_iniciar', 'suspendido'].includes(row.situacion)" class="ui-secondary">{{ diasTexto(row.dias) }}</span></template>
                <template #cell-situacion="{ value }"><ui-status v-bind="situacionDe(value)" /></template>
                <template #cell-ejecutado="{ value }">{{ porciento(value) }}</template>
                <template #cell-alertas="{ value }"><ui-tooltip v-if="value.length" :text="value.join(', ')"><ui-badge tone="warning" :label="String(value.length)" /></ui-tooltip><template v-else>—</template></template>
            </ui-search-page>
        </app-frame>`,
});
