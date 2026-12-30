/** Almacén > Plan anual de adquisiciones > Catálogo: Buscar, the entries of a year with their totals (docs/es/almacen/plan-adquisiciones.md). */
import { PAGE_SIZES, mountScreen, page, useSearch } from "../../../stylebook/index.js";
import { ESTADOS, api, estadoDe, opcionesDe } from "./paa.js";

const { vigencia, vigencias, modalidades, fuentes } = page.screen;

const COLUMNAS = [
    { key: "number", label: "Código", align: "center", fit: true },
    { key: "description", label: "Descripción", width: "24rem" },
    { key: "start_date", label: "Inicio", secondary: "duration", format: "date", align: "center", fit: true },
    { key: "method_name", label: "Modalidad y fuente", secondary: "source_name", width: "16rem" },
    { key: "total", label: "Valor estimado", format: "money", fit: true },
    { key: "current_year", label: "Valor en la vigencia", format: "money", fit: true },
    { key: "responsible", label: "Responsable" },
    { key: "estado", label: "Estado", align: "center", nowrap: true, fit: true },
];

/** The routes of the server for each format of the menu. */
const RUTAS = { pdf: "pdf-listado", excel: "excel" };

mountScreen({
    setup() {
        const sumas = Vue.ref({ total: 0, current_year: 0 });
        /** The totals of every page come with each one. */
        const apiConSumas = {
            ...api,
            async post(ruta, datos, opciones) {
                const respuesta = await api.post(ruta, datos, opciones);
                if (respuesta.status) {
                    sumas.value = { total: respuesta.estimado, current_year: respuesta.vigente };
                }
                return respuesta;
            },
        };
        const busqueda = useSearch(apiConSumas, { one: "el PAA", many: "PAA con esos filtros", lists: ["modalidad", "fuente", "responsable"], dateTo: "", start: { vigencia, estado: "S" } });
        busqueda.run(busqueda.page);
        return {
            busqueda, sumas, PAGE_SIZES, COLUMNAS, vigencias, estadoDe,
            modalidades: opcionesDe(modalidades), fuentes: opcionesDe(fuentes),
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
            exportar: (formato) => busqueda.exportAs(RUTAS[formato]),
        };
    },
    computed: {
        /** Active or annulled, never both, so the totals mean something. */
        estados() {
            return this.busqueda.statuses(ESTADOS, "").slice(1);
        },
        totales() {
            return { description: `Total de los ${this.busqueda.total} resultados`, ...this.sumas };
        },
    },
    template: `
        <app-frame @action="exportar">
            <ui-search-page title="Buscar PAA" icon="list" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'PAA: ' + busqueda.total" :columns="COLUMNAS" :rows="busqueda.rows" :totals="totales" :current="busqueda.marked"
                :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #filters>
                    <ui-select v-model="busqueda.filters.vigencia" label="Vigencia" :options="vigencias" @update:model-value="busqueda.run()" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Código o descripción" type="search" placeholder="Código o cualquier parte de la descripción" />
                    <ui-input v-model="busqueda.filters.responsable" label="Responsable" type="search" placeholder="Nombre o cargo" />
                    <ui-select v-model="busqueda.filters.modalidad" label="Modalidad" placeholder="Todas" :options="modalidades" @update:model-value="busqueda.run()" />
                    <ui-select v-model="busqueda.filters.fuente" label="Fuente" placeholder="Todas" :options="fuentes" @update:model-value="busqueda.run()" />
                    <ui-segmented class="ui-span-auto" label="Estado" :model-value="busqueda.filters.estado" :options="estados" @update:model-value="busqueda.setStatus" />
                </template>
                <template #cell-estado="{ row }"><ui-status v-bind="estadoDe(row)" /><span v-if="row.in_use" class="ui-secondary">En uso</span></template>
            </ui-search-page>
        </app-frame>`,
});
