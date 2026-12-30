/** Parametrización > Nómina > Variables generales: Buscar, una fila por vigencia (docs/es/gestion-humana/variables-generales.md). */
import { PAGE_SIZES, mountScreen, useSearch } from "../../../stylebook/index.js";
import { apiDeBusqueda } from "../comun/busqueda.js";
import { api } from "./generales.js";

const COLUMNAS = [
    { key: "vigencia", label: "Vigencia", align: "center", fit: true },
    { key: "uvt", label: "UVT", format: "money" },
    { key: "salario", label: "Salario mínimo", format: "money" },
    { key: "transporte", label: "Auxilio de transporte", format: "money" },
    { key: "alimentacion", label: "Subsidio de alimentación", format: "money" },
    { key: "bonificacion", label: "Bonificación por servicios", align: "center" },
    { key: "recreacion", label: "Días de recreación", align: "center" },
    { key: "horas", label: "Horas mensuales", align: "center" },
];

mountScreen({
    setup() {
        const busqueda = useSearch(apiDeBusqueda(api), { one: "la vigencia", many: "vigencias con ese filtro", dateTo: "" });
        busqueda.run(busqueda.page);
        return { busqueda, PAGE_SIZES, COLUMNAS, abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); } };
    },
    computed: {
        /** Lo que en cero hay que escribir a mano en la nómina va vacío, para señalarlo. */
        filas() {
            return this.busqueda.rows.map((fila) => ({
                ...fila,
                bonificacion: fila.tope_bonificacion > 0 ? `${fila.bonificacion_menor} % y ${fila.bonificacion_mayor} %` : "",
                recreacion: fila.dias_recreacion || "",
                horas: fila.horas_mensuales || "",
            }));
        },
    },
    template: `
        <app-frame>
            <ui-search-page title="Buscar variables generales" icon="calendar" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'Vigencias: ' + busqueda.total" :columns="COLUMNAS" :rows="filas" :current="busqueda.marked"
                :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #filters><ui-input v-model="busqueda.filters.texto" label="Vigencia" type="search" inputmode="numeric" maxlength="4" placeholder="Ej. 2026" /></template>
                <template v-for="columna in ['bonificacion', 'recreacion', 'horas']" :key="columna" #[\`cell-\${columna}\`]="{ row }"><template v-if="row[columna]">{{ row[columna] }}</template><ui-status v-else tone="warning" label="Falta" /></template>
            </ui-search-page>
        </app-frame>`,
});
