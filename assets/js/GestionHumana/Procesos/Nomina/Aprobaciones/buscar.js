/** Gestión Humana > Procesos > Nómina > Aprobar liquidación: Buscar. */
import { PAGE_SIZES, mountScreen, page, useSearch } from "../../../../stylebook/index.js";
import { mesTexto } from "../Preliquidacion/preliquidacion.js";
import { ESTADOS, api } from "./aprobacion.js";

const { computed } = Vue;

const COLUMNAS = [
    { key: "numero", label: "Número", align: "center", fit: true },
    { key: "fecha", label: "Fecha", format: "date", align: "center", nowrap: true, fit: true },
    { key: "nombre", label: "Tercero" },
    { key: "descripcion", label: "Liquidación" },
    { key: "cdp", label: "CDP", align: "center", fit: true },
    { key: "rp", label: "RP", align: "center", fit: true },
    { key: "valor", label: "Valor", format: "money", nowrap: true, fit: true },
    { key: "estado", label: "Estado", align: "center", fit: true },
];

mountScreen({
    setup() {
        const busqueda = useSearch(api, { one: "la aprobación", many: "aprobaciones con esos filtros", numbers: ["liquidacion", "cdp", "rp"], dateTo: "" });
        busqueda.run(busqueda.page);

        return {
            busqueda, PAGE_SIZES, COLUMNAS, mesTexto,
            opcionesEstado: computed(() => busqueda.statuses(Object.fromEntries(Object.keys(page.screen.estados).map((valor) => [valor, { label: ESTADOS[valor].label }])), "Todas")),
            estadoDe: (valor) => ESTADOS[valor],
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
        };
    },
    template: `
        <app-frame @action="busqueda.exportAs">
            <ui-search-page title="Buscar liquidación aprobada" icon="check" :loading="busqueda.isLoading" :statuses="opcionesEstado" :status="busqueda.filters.estado" :total="busqueda.total" :results-title="'Aprobaciones: ' + busqueda.total"
                :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked" :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES"
                @search="busqueda.run()" @clear="busqueda.clear" @status="busqueda.setStatus" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Número" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" />
                    <ui-input v-model="busqueda.filters.liquidacion" label="Liquidación" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.cdp" label="CDP" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.rp" label="RP" type="search" inputmode="numeric" maxlength="9" placeholder="Número exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Tercero o liquidación" type="search" icon="search" placeholder="Documento, nombre o descripción" :disabled="busqueda.isExact" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Valor exacto" :disabled="busqueda.isExact" />
                    <period-field class="ui-span-3" v-model:from="busqueda.filters.fecha_inicial" v-model:to="busqueda.filters.fecha_final" label="Fecha" :disabled="busqueda.isAnyDate" />
                </template>
                <template #cell-nombre="{ row }"><strong>{{ row.nombre }}</strong><span class="ui-secondary">{{ row.tercero }}</span></template>
                <template #cell-descripcion="{ row }">{{ row.liquidacion }} - {{ row.descripcion }}<span class="ui-secondary">{{ mesTexto(row.mes) }}</span></template>
                <template #cell-estado="{ row }"><ui-status :tone="estadoDe(row.estado).tone" :label="estadoDe(row.estado).label" /></template>
            </ui-search-page>
        </app-frame>`,
});
