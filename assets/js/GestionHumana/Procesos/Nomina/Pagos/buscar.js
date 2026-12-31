/** Gestión Humana > Procesos > Nómina > Pago de empleados: Buscar. */
import { PAGE_SIZES, mountScreen, page, useSearch } from "../../../../stylebook/index.js";
import { mesTexto } from "../Preliquidacion/preliquidacion.js";
import { ESTADOS, RETROACTIVO, api } from "./pago.js";

const { computed } = Vue;
const { estados, tipos } = page.screen;

const COLUMNAS = [
    { key: "id", label: "Número", align: "center", fit: true },
    { key: "fecha", label: "Fecha", format: "date", align: "center", nowrap: true, fit: true },
    { key: "mes", label: "Mes que se paga", format: mesTexto, nowrap: true, fit: true },
    { key: "descripcion", label: "Descripción" },
    { key: "preliquidacion", label: "Preliquidación", align: "center", fit: true, format: (valor) => valor || "" },
    { key: "personas", label: "Personas", align: "center", fit: true },
    { key: "neto", label: "Neto a pagar", format: "money", nowrap: true, fit: true },
    { key: "planilla", label: "Planilla", align: "center", fit: true },
    { key: "solicitud", label: "Solicitud de CDP", align: "center", fit: true },
    { key: "estado", label: "Estado", align: "center", fit: true },
];
const TIPOS = [{ value: "", label: "Todos" }, ...Object.entries(tipos).map(([value, label]) => ({ value, label }))];

mountScreen({
    setup() {
        const busqueda = useSearch(api, { one: "el pago", many: "pagos con esos filtros", numbers: ["preliquidacion", "solicitud", "planilla"], lists: ["mes", "tipo"], dateTo: "" });
        busqueda.run(busqueda.page);

        return {
            busqueda, PAGE_SIZES, COLUMNAS, TIPOS, RETROACTIVO,
            opcionesEstado: computed(() => busqueda.statuses(Object.fromEntries(Object.entries(estados).map(([valor, label]) => [valor, { label }])), "Todos")),
            estadoDe: (valor) => ESTADOS[valor],
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
        };
    },
    template: `
        <app-frame @action="busqueda.exportAs">
            <ui-search-page title="Buscar pago de empleados" icon="money" :loading="busqueda.isLoading" :statuses="opcionesEstado" :status="busqueda.filters.estado" :total="busqueda.total" :results-title="'Pagos: ' + busqueda.total"
                :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked" :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES"
                @search="busqueda.run()" @clear="busqueda.clear" @status="busqueda.setStatus" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Número" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" />
                    <ui-input v-model="busqueda.filters.preliquidacion" label="Preliquidación" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.planilla" label="Planilla" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.solicitud" label="Solicitud de CDP" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" icon="search" placeholder="Descripción, nombre o documento" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.mes" label="Mes que se paga" type="month" :disabled="busqueda.isExact" />
                    <ui-select v-model="busqueda.filters.tipo" label="Tipo de pago" :options="TIPOS" :disabled="busqueda.isExact" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Neto exacto" :disabled="busqueda.isExact" />
                    <period-field class="ui-span-3" v-model:from="busqueda.filters.fecha_inicial" v-model:to="busqueda.filters.fecha_final" label="Fecha" :disabled="busqueda.isAnyDate" />
                </template>
                <template #cell-descripcion="{ row }">{{ row.descripcion }} <ui-badge v-if="row.tipo === RETROACTIVO" tone="info" label="Retroactivo" /></template>
                <template #cell-estado="{ row }"><ui-status :tone="estadoDe(row.estado).tone" :label="estadoDe(row.estado).label" /></template>
            </ui-search-page>
        </app-frame>`,
});
