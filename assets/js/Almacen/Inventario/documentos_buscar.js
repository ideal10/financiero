/** Almacén > Inventario permanente > Entradas, Salidas y Traslados: Buscar (docs/es/almacen/inventario.md). */
import { PAGE_SIZES, mountScreen, page, useSearch } from "../../stylebook/index.js";
import { CONTROLES, ESTADOS, api, opcion, urlDe } from "./comun.js";

const { titulo, tipos, bodegas } = page.screen;
const isTraslado = Object.keys(tipos).length === 1;

const COLUMNAS = [
    { key: "tipo_nombre", label: "Documento", secondary: "control_nombre" },
    { key: "numero", label: "Número", align: "center", fit: true },
    { key: "fecha", label: "Fecha", format: "date", align: "center", nowrap: true, fit: true },
    { key: "bodega", label: "Bodega" },
    isTraslado ? { key: "destino", label: "Bodega de destino" } : { key: "tercero_nombre", label: "Tercero", secondary: "tercero" },
    { key: "descripcion", label: "Descripción", width: "32%" },
    { key: "costo", label: "Costo", format: "money", fit: true },
    { key: "estado", label: "Estado", align: "center", fit: true },
];

mountScreen({
    setup() {
        const busqueda = useSearch(api, { one: "el documento", many: "documentos", lists: ["tipo", "control", "bodega"] });
        busqueda.run(busqueda.page);
        return {
            busqueda, PAGE_SIZES, COLUMNAS, CONTROLES, ESTADOS, titulo, isTraslado,
            TIPOS: Object.entries(tipos).map(([value, label]) => ({ value, label })),
            BODEGAS: bodegas.map(opcion),
            abrir: ({ id }) => { window.location.href = urlDe(`ver/${id}`); },
        };
    },
    computed: {
        estados() {
            return this.busqueda.statuses(ESTADOS, "Todos");
        },
    },
    template: `
        <app-frame @action="busqueda.exportAs">
            <ui-search-page icon="box" :title="titulo" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'Documentos: ' + busqueda.total" :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked"
                :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Número" type="search" inputmode="numeric" maxlength="9" placeholder="Búsqueda exacta" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Descripción, soporte, tercero o artículo" type="search" :disabled="busqueda.isExact" />
                    <ui-select v-if="!isTraslado" v-model="busqueda.filters.tipo" label="Tipo" :options="[{ value: '', label: 'Todos' }, ...TIPOS]" :disabled="busqueda.isExact" />
                    <ui-select v-model="busqueda.filters.bodega" label="Bodega" :options="[{ value: '', label: 'Todas' }, ...BODEGAS]" :disabled="busqueda.isExact" />
                    <ui-select v-model="busqueda.filters.control" label="Control" :options="[{ value: '', label: 'Todos' }, ...CONTROLES]" :disabled="busqueda.isExact" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Costo exacto" :disabled="busqueda.isExact" />
                    <period-field class="ui-span-3" v-model:from="busqueda.filters.fecha_inicial" v-model:to="busqueda.filters.fecha_final" label="Fechas" :disabled="busqueda.isAnyDate" />
                    <ui-segmented class="ui-span-auto" label="Estado" :model-value="busqueda.filters.estado" :options="estados" @update:model-value="busqueda.setStatus" />
                </template>
                <template #cell-estado="{ row }"><ui-status :tone="ESTADOS[row.estado].tone" :label="ESTADOS[row.estado].label" /></template>
            </ui-search-page>
        </app-frame>`,
});
