/**
 * <pantalla-buscar :parametro :columnas>: el Buscar de las pantallas de Nómina, con sus
 * filtros. El espacio `filtros` agrega los de cada una ({filtros, buscar}) y `nota`, un aviso;
 * los `cell-…` dibujan una celda, como en <ui-table>.
 */
import { PAGE_SIZES, useSearch } from "../../../stylebook/index.js";

/** La búsqueda estándar (useSearch) sobre el `getBuscar` de estas pantallas, que responde {data: {filas, total, paginas, estados}}. */
export const apiDeBusqueda = (api) => ({
    ...api,
    async post(_ruta, datos, opciones) {
        const respuesta = await api.post("getBuscar", { ...datos, por_pagina: datos.por_pagina || 0 }, opciones);
        return respuesta.status ? { status: true, data: respuesta.data.filas, total: respuesta.data.total, paginas: respuesta.data.paginas, estados: respuesta.data.estados ?? {} } : respuesta;
    },
});

/** La celda y el filtro del estado dicen lo mismo. `femenino`: la variable está "Activa". */
const estadosDe = (femenino) => ({ S: { label: femenino ? "Activa" : "Activo", tone: "success" }, N: { label: femenino ? "Inactiva" : "Inactivo", tone: "danger" } });

const plural = (estados) => Object.fromEntries(Object.entries(estados).map(([valor, { label }]) => [valor, { label: `${label}s` }]));

export const PantallaBuscar = {
    props: {
        /** Lo que describe la pantalla: api, el, plural, icono y femenino. */
        parametro: { type: Object, required: true },
        columnas: { type: Array, required: true },
        /** Qué se escribe en el campo Buscar. */
        ejemplo: { type: String, default: "Código o nombre" },
        /** Los filtros propios que empiezan con un valor. */
        inicio: { type: Object, default: () => ({}) },
        /** Los demás filtros propios. */
        listas: { type: Array, default: () => [] },
        /** Sin ella, el servidor responde todas las filas. */
        paginada: { type: Boolean, default: false },
        /** Lo que no se inactiva no lleva el filtro ni la columna. */
        conEstado: { type: Boolean, default: true },
    },
    setup(props, { slots }) {
        const { api, el, plural: varios, femenino } = props.parametro;
        const busqueda = useSearch(apiDeBusqueda(api), { one: el, many: varios, lists: props.listas, dateTo: "", start: props.inicio });
        const estados = estadosDe(femenino);
        busqueda.run(busqueda.page);

        return {
            busqueda, PAGE_SIZES,
            celdas: Object.keys(slots).filter((nombre) => nombre.startsWith("cell-")),
            titulo: varios.charAt(0).toUpperCase() + varios.slice(1),
            todas: Vue.computed(() => [...props.columnas, ...(props.conEstado ? [{ key: "estado", label: "Estado", align: "center", fit: true }] : [])]),
            opcionesEstado: Vue.computed(() => (props.conEstado ? busqueda.statuses(plural(estados), femenino ? "Todas" : "Todos") : [])),
            estadoDe: (valor) => estados[valor] ?? estados.N,
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
        };
    },
    template: `
        <ui-search-page :title="'Buscar ' + parametro.plural" :icon="parametro.icono" :loading="busqueda.isLoading" :statuses="opcionesEstado" :status="busqueda.filters.estado" :total="busqueda.total" :results-title="titulo + ': ' + busqueda.total"
            :columns="todas" :rows="busqueda.rows" :current="busqueda.marked" :empty="busqueda.empty" :page="busqueda.page" :pages="paginada ? busqueda.pages : 0" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES"
            @search="busqueda.run()" @clear="busqueda.clear" @status="busqueda.setStatus" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
            <template #note><slot name="nota" /></template>
            <template #filters>
                <slot name="filtros" :filtros="busqueda.filters" :buscar="() => busqueda.run()" />
                <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Buscar" type="search" icon="search" :placeholder="ejemplo" />
            </template>
            <template v-for="nombre in celdas" :key="nombre" #[nombre]="celda"><slot :name="nombre" v-bind="celda" /></template>
            <template #cell-estado="{ value }"><ui-status :tone="estadoDe(value).tone" :label="estadoDe(value).label" /></template>
        </ui-search-page>`,
};
