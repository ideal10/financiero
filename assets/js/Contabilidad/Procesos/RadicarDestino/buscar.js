/** Contabilidad > Procesos > Radicar destino de compra: Buscar, with the standard search (docs/es/contabilidad/radicar-destino-compra.md). */
import { PAGE_SIZES, mountScreen, useSearch } from "../../../stylebook/index.js";
import { ESTADOS, api, estadoDe, urlDe } from "./radicado.js";

const COLUMNAS = [
    { key: "id", label: "Código", align: "center", fit: true },
    { key: "date", label: "Fecha", format: "date", align: "center", nowrap: true, fit: true },
    { key: "budget_commitment", label: "RP", align: "center", fit: true },
    { key: "fiscal_year", label: "Vigencia RP", align: "center", fit: true },
    { key: "contract", label: "Contrato", align: "center", fit: true },
    { key: "third_party_name", label: "Tercero", secondary: "third_party" },
    { key: "purpose", label: "Objeto", width: "38%" },
    { key: "value", label: "Valor", format: "money", fit: true },
    { key: "status", label: "Estado", align: "center", fit: true },
];

mountScreen({
    setup() {
        const busqueda = useSearch(api, { one: "el radicado", many: "radicados", numbers: ["rp"] });
        busqueda.run(busqueda.page);
        return {
            busqueda, PAGE_SIZES, COLUMNAS, estadoDe,
            abrir: ({ id }) => { window.location.href = urlDe(`ver/${id}`); },
        };
    },
    computed: {
        estados() {
            return this.busqueda.statuses(ESTADOS, "Todos");
        },
        totales() {
            return [{ label: "Radicados activos", value: this.busqueda.totals.S?.amount ?? 0, format: "money" }];
        },
        marcado() {
            return this.busqueda.marked === null ? null : String(this.busqueda.marked);
        },
    },
    template: `
        <app-frame @action="busqueda.excel">
            <ui-search-page title="Buscar Destinos de Compra" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'Radicados: ' + busqueda.total" :columns="COLUMNAS" :rows="busqueda.rows" :current="marcado"
                :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Código" type="search" inputmode="numeric" maxlength="9" placeholder="Búsqueda exacta" />
                    <ui-input v-model="busqueda.filters.rp" label="N.º de RP" type="search" inputmode="numeric" maxlength="9" placeholder="Exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Objeto, tercero o contrato" type="search" placeholder="Objeto, documento o nombre del tercero, o contrato" :disabled="busqueda.isExact" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Valor exacto" :disabled="busqueda.isExact" />
                    <ui-date-input v-model="busqueda.filters.fecha_inicial" label="Fecha inicial" :disabled="busqueda.isAnyDate" />
                    <ui-date-input v-model="busqueda.filters.fecha_final" label="Fecha final" :disabled="busqueda.isAnyDate" />
                    <ui-segmented class="ui-span-auto" label="Estado" :model-value="busqueda.filters.estado" :options="estados" @update:model-value="busqueda.setStatus" />
                </template>
                <template #summary><ui-summary :items="totales" /></template>
                <template #cell-status="{ row }"><ui-status :tone="estadoDe(row.status).tone" :label="estadoDe(row.status).label" /></template>
            </ui-search-page>
        </app-frame>`,
});
