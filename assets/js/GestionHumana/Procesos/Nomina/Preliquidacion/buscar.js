/** Gestión Humana > Procesos > Nómina > Preliquidación: Buscar. */
import { PAGE_SIZES, mountScreen, page, useSearch } from "../../../../stylebook/index.js";
import { ESTADOS, api, mesTexto } from "./preliquidacion.js";

const { computed } = Vue;
const { estados, variables } = page.screen;

const COLUMNAS = [
    { key: "id", label: "Número", align: "center", fit: true },
    { key: "fecha", label: "Fecha", format: "date", align: "center", nowrap: true, fit: true },
    { key: "mes", label: "Mes que se paga", format: mesTexto, nowrap: true, fit: true },
    { key: "descripcion", label: "Descripción", secondary: "pagos" },
    { key: "personas", label: "Personas", align: "center", fit: true },
    { key: "total", label: "Valor", format: "money", nowrap: true, fit: true },
    { key: "liquidacion", label: "Liquidación", align: "center", fit: true },
    { key: "estado", label: "Estado", align: "center", fit: true },
];

mountScreen({
    setup() {
        const busqueda = useSearch(api, { one: "la preliquidación", many: "preliquidaciones con esos filtros", numbers: ["liquidacion"], lists: ["variable", "mes"], dateTo: "" });
        busqueda.run(busqueda.page);

        return {
            busqueda, PAGE_SIZES, COLUMNAS,
            opcionesVariable: variables.map(({ code, name }) => ({ value: code, label: `${code} - ${name}` })),
            opcionesEstado: computed(() => busqueda.statuses(Object.fromEntries(Object.entries(estados).map(([valor, label]) => [valor, { label }])), "Todas")),
            estadoDe: (valor) => ESTADOS[valor],
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
        };
    },
    template: `
        <app-frame @action="busqueda.exportAs">
            <ui-search-page title="Buscar preliquidación" icon="calculator" :loading="busqueda.isLoading" :statuses="opcionesEstado" :status="busqueda.filters.estado" :total="busqueda.total" :results-title="'Preliquidaciones: ' + busqueda.total"
                :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked" :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES"
                @search="busqueda.run()" @clear="busqueda.clear" @status="busqueda.setStatus" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Número" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" />
                    <ui-input v-model="busqueda.filters.liquidacion" label="Liquidación" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" icon="search" placeholder="Descripción, nombre o documento" :disabled="busqueda.isExact" />
                    <ui-combobox v-model="busqueda.filters.variable" class="ui-span-2" label="Pago" placeholder="Todos" clearable :options="opcionesVariable" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.mes" label="Mes que se paga" type="month" :disabled="busqueda.isExact" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Valor exacto" :disabled="busqueda.isExact" />
                    <period-field class="ui-span-3" v-model:from="busqueda.filters.fecha_inicial" v-model:to="busqueda.filters.fecha_final" label="Fecha" :disabled="busqueda.isAnyDate" />
                </template>
                <template #cell-estado="{ row }"><ui-status :tone="estadoDe(row.estado).tone" :label="estadoDe(row.estado).label" /></template>
            </ui-search-page>
        </app-frame>`,
});
