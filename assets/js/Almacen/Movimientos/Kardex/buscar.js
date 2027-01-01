/** Kardex > Documentos: Buscar (docs/es/almacen/kardex.md). */
import { PAGE_SIZES, mountScreen, page, server, useSearch } from "../../../stylebook/index.js";
import { deCatalogo, urlDocumento } from "./comun.js";

const api = server(page.screen.base);
const ESTADOS = Object.fromEntries(Object.entries(page.screen.estados).map(([estado, label]) => [estado, { label: `${label}s` }]));
const comoTexto = ({ value, label }) => ({ value: String(value), label });

mountScreen({
    setup() {
        const busqueda = useSearch(api, { one: "un documento con el número", many: "documentos con esos filtros", lists: ["tipo", "bodega"], dateTo: "" });
        busqueda.run(busqueda.page);
        return {
            busqueda, PAGE_SIZES,
            TIPOS: page.screen.tipos.map(deCatalogo).map(comoTexto),
            BODEGAS: page.screen.bodegas.map(deCatalogo).map(comoTexto),
            abrir: ({ id }) => { window.location.href = urlDocumento(id); },
            COLUMNAS: [
                { key: "tipo", label: "Tipo", nowrap: true },
                { key: "numero", label: "Número", align: "center", fit: true },
                { key: "fecha", label: "Fecha", format: "date", align: "center", fit: true },
                { key: "flujo", label: "Flujo", nowrap: true, fit: true },
                { key: "tercero", label: "Tercero", secondary: "soporte" },
                { key: "detalle", label: "Detalle" },
                { key: "usuario", label: "Usuario", nowrap: true, fit: true },
                { key: "total", label: "Valor", format: "money", fit: true },
                { key: "estado", label: "Estado", align: "center", nowrap: true, fit: true },
            ],
        };
    },
    computed: {
        estados() {
            return this.busqueda.statuses(ESTADOS, "Todos");
        },
    },
    template: `
        <app-frame>
            <ui-search-page title="Buscar Documentos del kardex" icon="search" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'Documentos: ' + busqueda.total" :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked"
                :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #note><ui-alert tone="warning">Doble clic en una fila para abrir el documento: ahí se revierte o se anula. Cada tipo tiene su propia numeración.</ui-alert></template>
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Número" inputmode="numeric" autocomplete="off" />
                    <ui-combobox v-model="busqueda.filters.tipo" label="Tipo" placeholder="Todos" clearable :options="TIPOS" @update:model-value="busqueda.run()" />
                    <ui-combobox v-model="busqueda.filters.bodega" label="Bodega" placeholder="Todas" clearable :options="BODEGAS" :disabled="busqueda.isExact" @update:model-value="busqueda.run()" />
                    <period-field class="ui-span-3" v-model:from="busqueda.filters.fecha_inicial" v-model:to="busqueda.filters.fecha_final" label="Fechas" :disabled="busqueda.isAnyDate" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" placeholder="Tercero, soporte, motivo o artículo" :disabled="busqueda.isExact" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Valor exacto" :disabled="busqueda.isExact" />
                    <ui-segmented class="ui-span-auto" label="Estado" :model-value="busqueda.filters.estado" :options="estados" @update:model-value="busqueda.setStatus" />
                </template>
                <template #cell-tipo="{ row }">{{ row.tipo }}<span v-if="row.corrige" class="ui-secondary">de {{ row.corrige }}</span></template>
                <template #cell-estado="{ row }"><ui-status :tone="row.estado_tono" :label="row.estado_nombre" /><span v-if="row.revertido" class="ui-secondary">Con reversiones</span></template>
            </ui-search-page>
        </app-frame>`,
});
