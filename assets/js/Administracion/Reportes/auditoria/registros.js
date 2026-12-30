/**
 * La tabla de registros de Auditoría, que es la misma en el reporte y en la
 * ventana que abren los mapas de actividad y los casos de los indicadores.
 */
import { api, avisar, cuantos } from "./comun.js";

const COLUMNAS = [
    { key: "id", label: "Id", align: "center" },
    { key: "modulo", label: "Módulo" },
    { key: "opcion", label: "Opción" },
    { key: "funcion", label: "Función" },
    { key: "usuario", label: "Usuario" },
    { key: "rol", label: "Rol" },
    { key: "accion", label: "Acción", align: "center" },
    { key: "consecutivo", label: "Consecutivo", align: "center" },
    { key: "fecha", label: "Fecha", align: "center" },
    { key: "ip", label: "Ip" },
    { key: "opciones", label: "Opciones", align: "center", fit: true },
];

export const TablaRegistros = {
    props: { filas: { type: Array, required: true }, cargando: { type: Boolean, default: false } },
    emits: ["ver"],
    data: () => ({ COLUMNAS }),
    template: `
        <ui-table :columns="COLUMNAS" :rows="filas" :loading="cargando" caption="Registros de auditoría" empty="No hay registros con estos filtros.">
            <template #cell-opciones="{ row }">
                <ui-button v-if="row.con_detalle" size="sm" icon="eye" icon-only label="Ver" @click="$emit('ver', row.id)" />
            </template>
        </ui-table>`,
};

/** Los registros de una casilla de los mapas o de un caso, por páginas. Se abre con abrir(). */
export const VentanaRegistros = {
    components: { TablaRegistros },
    props: { /** Los filtros aplicados al reporte. */ filtros: { type: Object, default: null } },
    emits: ["ver"],
    data: () => ({ casilla: null }),
    computed: {
        cantidad() {
            return this.casilla.cargando && !this.casilla.total ? "Cargando…" : cuantos(this.casilla.total, "registro", "registros");
        },
    },
    methods: {
        /** `filtros` son los de la casilla o el caso, que se suman a los del reporte o los reemplazan. */
        abrir(encabezado, titulo, filtros) {
            this.casilla = { encabezado, titulo, filtros, cargando: true, registros: [], total: 0, pagina: 1, paginas: 1 };
            this.consultar(1);
        },
        async consultar(pagina) {
            const casilla = this.casilla;
            casilla.cargando = true;
            const respuesta = await api.post("datos", { ...this.filtros, ...casilla.filtros, pagina, por_pagina: 25 }, { quiet: true });
            // Se cerró, o se abrió otra casilla, mientras respondía.
            if (casilla !== this.casilla) {
                return;
            }
            casilla.cargando = false;
            if (!respuesta.status) {
                this.casilla = null;
                avisar(respuesta.msg);
                return;
            }
            Object.assign(casilla, { registros: respuesta.data, total: respuesta.total_records, pagina: respuesta.page, paginas: respuesta.total_pages });
        },
    },
    template: `
        <ui-modal :model-value="casilla !== null" size="xl" :title="casilla?.encabezado" @close="casilla = null">
            <div class="ui-page__results">
                <h3 class="ui-page__title">{{ casilla.titulo }}</h3>
                <ui-badge tone="primary" pill :label="cantidad" />
            </div>
            <tabla-registros :filas="casilla.registros" :cargando="casilla.cargando" max-height="50vh" @ver="$emit('ver', $event)" />
            <ui-pagination v-if="casilla.paginas > 1" :page="casilla.pagina" :pages="casilla.paginas" @change="consultar" />
        </ui-modal>`,
};
