/** Almacén > Inventario permanente > Existencias: lo que había al terminar un día (docs/es/almacen/inventario.md). */
import { PAGE_SIZES, formatDate, mountScreen, page, useSearch } from "../../stylebook/index.js";
import { CONTROLES, api, cantidad, opcion } from "./comun.js";

const { bodegas, grupos, hoy } = page.screen;

const COLUMNAS = [
    { key: "codigo", label: "Artículo", secondary: "nombre" },
    { key: "grupo", label: "Grupo" },
    { key: "bodega", label: "Bodega" },
    { key: "unidad", label: "Unidad", fit: true },
    { key: "movimiento", label: "Último movimiento", secondary: "documento" },
    { key: "fecha", label: "Fecha", format: "date", nowrap: true, fit: true },
    { key: "cantidad", label: "Cantidad", align: "right", fit: true, format: cantidad },
    { key: "unitario", label: "Costo unitario", format: "money", fit: true },
    { key: "costo", label: "Valor", format: "money", fit: true },
];

mountScreen({
    setup() {
        // La fecha de corte es la final de la búsqueda común; no hay inicial.
        const busqueda = useSearch(api, { one: "la existencia", many: "existencias", lists: ["bodega", "grupo", "control"], dateTo: hoy });
        busqueda.run();
        return {
            busqueda, PAGE_SIZES, COLUMNAS, hoy,
            BODEGAS: [{ value: "", label: "Todas" }, ...bodegas.map(opcion)],
            GRUPOS: [{ value: "", label: "Todos" }, ...grupos.map(opcion)],
            // El contable es el que se muestra sin escoger.
            CONTROLES: CONTROLES.map(({ value, label }) => ({ value: value === "contable" ? "" : value, label })),
            abrir({ codigo, bodega_id: bodega }) {
                const { control, fecha_final: fecha } = busqueda.filters;
                window.open(`${page.url}/almacen/inventario/kardex/buscar?${new URLSearchParams({ articulo: codigo, bodega, control: control || "contable", fecha_inicial: `${(fecha || hoy).slice(0, 4)}-01-01`, fecha_final: fecha || hoy })}`, "_blank");
            },
        };
    },
    computed: {
        titulo() {
            return `Existencias al ${formatDate(this.busqueda.filters.fecha_final || hoy)}: ${this.busqueda.total}`;
        },
        resumen() {
            return [{ label: "Valor de todas", value: this.busqueda.totals.existencias?.amount ?? 0, format: "money", strong: true }];
        },
    },
    template: `
        <app-frame @action="busqueda.exportAs">
            <ui-search-page icon="box" title="Buscar Existencias del Inventario" :loading="busqueda.isLoading" :results-title="titulo" :columns="COLUMNAS" :rows="busqueda.rows" empty="No había existencias en esa fecha con esos filtros."
                :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #note><ui-alert tone="warning" hint>Es lo que había al terminar el día escogido, con el movimiento que lo dejó así. Doble clic en un artículo para abrir su Kardex.</ui-alert></template>
                <template #filters>
                    <ui-date-input v-model="busqueda.filters.fecha_final" label="Fecha de corte" quick :max="hoy" />
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Artículo" type="search" placeholder="Código o nombre" />
                    <ui-select v-model="busqueda.filters.bodega" label="Bodega" :options="BODEGAS" />
                    <ui-select v-model="busqueda.filters.grupo" label="Grupo" :options="GRUPOS" />
                    <ui-select v-model="busqueda.filters.control" label="Control" :options="CONTROLES" />
                </template>
                <template #summary><ui-summary :items="resumen" /></template>
            </ui-search-page>
        </app-frame>`,
});
