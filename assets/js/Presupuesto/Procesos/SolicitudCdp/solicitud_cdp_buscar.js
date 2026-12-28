/** Presupuesto > Solicitud de CDP: Buscar, with the standard search, in the fiscal year of the user. */
import { PAGE_SIZES, mountScreen, page, useSearch } from "../../../stylebook/index.js";
import { ESTADOS, TIPOS_PRESUPUESTO, api, urlDeCdp } from "./solicitud.js";

const COLUMNAS = [
    { key: "number", label: "Número", align: "center", fit: true },
    { key: "requestDate", label: "Fecha", align: "center", nowrap: true, fit: true },
    { key: "purpose", label: "Objeto" },
    { key: "areaName", label: "Área solicitante" },
    { key: "certificates", label: "Certificados", align: "center", nowrap: true, fit: true },
    { key: "cdp", label: "CDP", align: "center", fit: true },
    { key: "value", label: "Valor", format: "money", fit: true },
    { key: "status", label: "Estado", align: "center", fit: true },
];

mountScreen({
    setup() {
        const busqueda = useSearch(api, { one: "la solicitud", many: "solicitudes", numbers: ["cdp", "certificado_paa", "certificado"], lists: ["area", "tipo"] });
        busqueda.run(busqueda.page);
        return {
            busqueda, PAGE_SIZES, COLUMNAS, ESTADOS, TIPOS_PRESUPUESTO, urlDeCdp,
            titulo: `Buscar Solicitudes de CDP de ${page.screen.vigencia}`,
            areas: page.screen.areas.map(({ code, name }) => ({ value: String(code), label: name })),
            abrir: (solicitud) => { window.location.href = api.urlOf(`ver/${solicitud.number}?vigencia=${solicitud.fiscalYear}`); },
        };
    },
    computed: {
        estados() {
            return this.busqueda.statuses(ESTADOS, "Todas");
        },
        totales() {
            return [["S", "Pendientes de CDP"], ["A", "Con CDP"]].map(([estado, label]) => ({ label, value: this.busqueda.totals[estado]?.amount ?? 0, format: "money" }));
        },
        marcada() {
            return this.busqueda.rows.find(({ number }) => number === this.busqueda.marked)?.id ?? null;
        },
    },
    template: `
        <app-frame @action="busqueda.excel">
            <ui-search-page :title="titulo" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'Solicitudes: ' + busqueda.total" :columns="COLUMNAS" :rows="busqueda.rows" :current="marcada"
                :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="N.º de solicitud" type="search" inputmode="numeric" maxlength="9" placeholder="Búsqueda exacta" />
                    <ui-input v-model="busqueda.filters.cdp" label="N.º de CDP" type="search" inputmode="numeric" maxlength="9" placeholder="Exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.certificado_paa" label="Certificado PAA" type="search" inputmode="numeric" maxlength="9" placeholder="Exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.certificado" label="Cert. de proyecto" type="search" inputmode="numeric" maxlength="9" placeholder="Exacto" :disabled="busqueda.isExact" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Objeto o proyecto" type="search" placeholder="Objeto, BPIN o nombre del proyecto" :disabled="busqueda.isExact" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Valor exacto" :disabled="busqueda.isExact" />
                    <ui-date-input v-model="busqueda.filters.fecha_inicial" label="Fecha inicial" :disabled="busqueda.isAnyDate" />
                    <ui-date-input v-model="busqueda.filters.fecha_final" label="Fecha final" :disabled="busqueda.isAnyDate" />
                    <ui-segmented class="ui-span-auto" label="Estado" :model-value="busqueda.filters.estado" :options="estados" @update:model-value="busqueda.setStatus" />
                    <ui-select v-model="busqueda.filters.area" label="Área" placeholder="Todas" :options="areas" :disabled="busqueda.isExact" @update:model-value="busqueda.run()" />
                    <ui-select v-model="busqueda.filters.tipo" label="Tipo de presupuesto" placeholder="Todos" :options="TIPOS_PRESUPUESTO" :disabled="busqueda.isExact" @update:model-value="busqueda.run()" />
                </template>
                <template #summary><ui-summary :items="totales" /></template>
                <template #cell-requestDate="{ row }">{{ row.requestDate }}<span class="ui-secondary">Vence {{ row.expiryDate }}</span></template>
                <template #cell-certificates="{ row }"><div v-if="row.procurementCertificate">PAA {{ row.procurementCertificate }}</div><div v-if="row.certificates">Proyecto {{ row.certificates }}</div><template v-if="!row.procurementCertificate && !row.certificates">—</template></template>
                <template #cell-cdp="{ row }"><a v-if="row.cdp" class="ui-link" :href="urlDeCdp(row.cdp, row.fiscalYear)" target="_blank" rel="noopener" title="Abrir el CDP en otra pestaña">{{ row.cdp }}</a><template v-else>—</template></template>
                <template #cell-status="{ row }"><ui-status :tone="ESTADOS[row.status]?.tone" :label="row.statusName" /></template>
            </ui-search-page>
        </app-frame>`,
});
