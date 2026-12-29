/**
 * Contabilidad > Procesos > Cierre de resultados and Cierre de costos: Buscar,
 * with the standard search. The server says which of the two it is.
 */
import { PAGE_SIZES, alert, confirm, mountScreen, page, server, toast, useSearch } from "../../../stylebook/index.js";

const { titulo, ruta, tipo, categoria } = page.screen;
const api = server(ruta);

/** CierreSearch::STATUS_NAMES */
const ESTADOS = { 1: { label: "Activo", tone: "success" }, 0: { label: "Anulado", tone: "danger" }, 2: { label: "Reversado", tone: "neutral" } };

const COLUMNAS = [
    { key: "id", label: "Consecutivo", align: "center", fit: true },
    { key: "date", label: "Fecha", format: "date", align: "center", fit: true },
    { key: "concept", label: "Descripción" },
    { key: "value", label: "Valor", format: "money", fit: true },
    { key: "status", label: "Estado", align: "center", fit: true },
    { key: "deshacer", label: "Deshacer", align: "center", fit: true },
];

mountScreen({
    setup() {
        // No end date: a closing is dated the last day of its month or year, even when it is made before.
        const busqueda = useSearch(api, { one: "el cierre", many: "cierres", dateTo: "" });
        busqueda.run(busqueda.page);

        /** As in the legacy search, only the first of the ones found can be undone. */
        const isPrimero = ({ id }) => busqueda.page === 1 && !busqueda.isLoading && busqueda.rows[0]?.id === id;

        async function deshacer({ id, concept: concepto }) {
            if (!await confirm({ title: `¿Borrar el cierre ${id}?`, message: `Se borrarán el comprobante ${tipo} - ${id} (${concepto}) y todas sus líneas. No se puede recuperar.`, tone: "danger", confirmText: "Borrar" })) {
                return;
            }
            const respuesta = await api.post("deshacer", { numero: id });
            if (!respuesta.status) {
                alert({ title: "No se borró el cierre", message: respuesta.msg, tone: "danger" });
                return;
            }
            toast.success(respuesta.msg);
            busqueda.run();
        }

        return {
            busqueda, titulo, PAGE_SIZES, COLUMNAS, isPrimero, deshacer,
            seAbre: categoria !== "",
            estadoDe: (estado) => ESTADOS[estado] ?? { label: estado, tone: "neutral" },
            abrir: ({ id }) => { window.open(`${page.url}/contabilidad/procesos/comprobantes/buscar/${categoria}/${tipo}/${id}`, "_blank", "noopener"); },
        };
    },
    computed: {
        estados() {
            // An object lists its number keys in order: the active ones go first.
            const [todos, anulado, activo, reversado] = this.busqueda.statuses(ESTADOS, "Todos");
            return [todos, activo, anulado, reversado];
        },
    },
    template: `
        <app-frame>
            <ui-search-page :title="titulo" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'Cierres: ' + busqueda.total" :columns="COLUMNAS" :rows="busqueda.rows" :openable="seAbre"
                :empty="busqueda.empty" :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #filters>
                    <ui-input v-model="busqueda.filters.numero" label="Consecutivo" type="search" inputmode="numeric" maxlength="9" placeholder="Búsqueda exacta" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Descripción" type="search" placeholder="Cualquier parte de la descripción" :disabled="busqueda.isExact" />
                    <ui-money-input v-model="busqueda.filters.valor" label="Valor exacto" :disabled="busqueda.isExact" />
                    <ui-date-input v-model="busqueda.filters.fecha_inicial" label="Fecha inicial" :disabled="busqueda.isAnyDate" />
                    <ui-date-input v-model="busqueda.filters.fecha_final" label="Fecha final" :disabled="busqueda.isAnyDate" />
                    <ui-segmented class="ui-span-auto" label="Estado" :model-value="busqueda.filters.estado" :options="estados" @update:model-value="busqueda.setStatus" />
                </template>
                <template #cell-status="{ row }"><ui-status v-bind="estadoDe(row.status)" /></template>
                <template #cell-deshacer="{ row }"><ui-button v-if="isPrimero(row)" variant="ghost" size="sm" icon="undo" icon-only label="Deshacer el cierre" @click="deshacer(row)" /></template>
            </ui-search-page>
        </app-frame>`,
});
