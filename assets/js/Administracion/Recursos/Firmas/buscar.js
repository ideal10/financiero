/** Administración > Recursos > Firmas pdf > Buscar (docs/es/administracion/firmas.md). */
import { PAGE_SIZES, mountScreen, page, useSearch } from "../../../stylebook/index.js";
import { AccionesFila, COLUMNA_ACCIONES } from "../../Sistema/acciones.js";
import { api, estadoDe } from "./firmas.js";

const COLUMNAS = [
    { key: "id", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Documento" },
    { key: "modulo", label: "Módulo" },
    { key: "estado", label: "Estado", align: "center", fit: true },
    COLUMNA_ACCIONES,
];
const TAMANOS = PAGE_SIZES.map((size) => ({ value: size, label: size ? String(size) : "Todo" }));

mountScreen({
    components: { AccionesFila },
    setup() {
        const busqueda = useSearch(api, { one: "el documento", many: "documentos", lists: ["codigo", "modulo"], dateTo: "" });
        busqueda.run(busqueda.page);

        return {
            busqueda, TAMANOS, COLUMNAS, estadoDe, modulos: page.screen.modulos,
            urlDe: ({ id }) => api.urlOf(`ver/${id}`),
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
        };
    },
    template: `
        <app-frame>
            <ui-search-page icon="edit" title="Buscar firmas pdf" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'Documentos: ' + busqueda.total" :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked"
                :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run">
                <template #filters>
                    <ui-input v-model="busqueda.filters.codigo" label="Código" type="search" inputmode="numeric" maxlength="9" placeholder="Empieza por…" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Nombre del documento" type="search" placeholder="Cualquier parte del nombre" />
                    <ui-select v-model="busqueda.filters.modulo" label="Módulo" placeholder="Todos" :options="modulos" />
                    <ui-select :model-value="busqueda.perPage" label="Por página" :options="TAMANOS" @update:model-value="busqueda.setPerPage(Number($event))" />
                </template>
                <template #cell-estado="{ row }"><ui-status v-bind="estadoDe(row.activo)" /></template>
                <template #cell-acciones="{ row }"><acciones-fila :url="urlDe(row)" :nombre="row.nombre" /></template>
            </ui-search-page>
        </app-frame>`,
});
