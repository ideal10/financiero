/** Administración > Sistema > Usuarios > Buscar (docs/es/administracion/usuarios.md), with the standard search. */
import { PAGE_SIZES, alert, mountScreen, page, useSearch } from "../../../stylebook/index.js";
import { AccionesFila, COLUMNA_ACCIONES } from "../acciones.js";
import { eliminarUsuario } from "./eliminar.js";
import { api, estadoDe } from "./usuarios.js";

const COLUMNAS = [
    { key: "id", label: "Código", align: "center", fit: true },
    { key: "nombre", label: "Nombre" },
    { key: "usuario", label: "Usuario" },
    { key: "documento", label: "Documento", nowrap: true },
    { key: "perfil", label: "Perfil" },
    { key: "estado", label: "Estado", align: "center", fit: true },
    COLUMNA_ACCIONES,
];

mountScreen({
    components: { AccionesFila },
    setup() {
        const busqueda = useSearch(api, { one: "el usuario", many: "usuarios", lists: ["perfil"], dateTo: "" });
        if (page.screen.perfil) {
            busqueda.filters.perfil = page.screen.perfil;
        }
        busqueda.run(busqueda.page);
        return {
            busqueda, PAGE_SIZES, COLUMNAS, estadoDe,
            perfiles: page.screen.perfiles,
            urlDe: ({ id }) => api.urlOf(`ver/${id}`),
            abrir: ({ id }) => { window.location.href = api.urlOf(`ver/${id}`); },
            async eliminar({ id }) {
                const datos = await api.post("datos", { id });
                if (!datos.status) {
                    alert({ title: datos.msg, tone: "danger" });
                } else if (await eliminarUsuario(id, datos)) {
                    busqueda.run(busqueda.page);
                }
            },
        };
    },
    computed: {
        estados() {
            return this.busqueda.statuses({ 1: { label: "Activos" }, 2: { label: "Inactivos" } }, "Todos");
        },
    },
    template: `
        <app-frame>
            <ui-search-page icon="users" title="Buscar usuarios" :loading="busqueda.isLoading" :total="busqueda.total" :results-title="'Usuarios: ' + busqueda.total" :columns="COLUMNAS" :rows="busqueda.rows" :current="busqueda.marked" empty="No se encontraron usuarios."
                :page="busqueda.page" :pages="busqueda.pages" :per-page="busqueda.perPage" :per-page-options="PAGE_SIZES" @search="busqueda.run()" @clear="busqueda.clear" @open="abrir" @page="busqueda.run" @per-page="busqueda.setPerPage">
                <template #filters>
                    <ui-input v-model="busqueda.filters.texto" class="ui-span-2" label="Usuario" type="search" placeholder="Nombre, documento, usuario, correo o perfil" />
                    <ui-select v-model="busqueda.filters.perfil" label="Perfil" placeholder="Todos" :options="perfiles" @update:model-value="busqueda.run()" />
                    <ui-segmented class="ui-span-auto" label="Estado" :model-value="busqueda.filters.estado" :options="estados" @update:model-value="busqueda.setStatus" />
                </template>
                <template #cell-estado="{ row }"><ui-status v-bind="estadoDe(row.activo)" /></template>
                <template #cell-acciones="{ row }"><acciones-fila :url="urlDe(row)" :nombre="row.nombre" @eliminar="eliminar(row)" /></template>
            </ui-search-page>
        </app-frame>`,
});
