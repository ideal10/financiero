/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Buscar.
 *
 * The search answers every account at once, as the legacy screen did, so the
 * pages and the status are taken here: a large chart does not fill the page
 * with thousands of rows, and each status says how many accounts it has.
 */
import { PAGE_SIZES, alert, mountScreen, openDocument } from "../../stylebook/index.js";
import { api, estadoDe, mismoEstado, urlDeCuenta } from "./catalogo_cuentas_comun.js";

const COLUMNAS = [
    { key: "code", label: "Número", nowrap: true, fit: true },
    { key: "name", label: "Descripción" },
    { key: "type", label: "Tipo", align: "center", fit: true },
    { key: "nature", label: "Naturaleza", align: "center", fit: true },
    { key: "status", label: "Estado", align: "center", fit: true },
];

const CATALOGOS = [{ value: "1", label: "Con auxiliares" }, { value: "2", label: "Todas" }];

/** CatalogoCuentasFilters::fromInput(), without the status. */
const filtrosIniciales = () => ({ search_cuenta: "", search_descripcion: "", select_naturaleza: "", select_tipo_catalogo: "1" });

mountScreen({
    data: () => ({
        COLUMNAS, CATALOGOS, PAGE_SIZES,
        filtros: filtrosIniciales(),
        /** The filters of what is on the table. */
        buscado: filtrosIniciales(),
        estado: "",
        naturalezas: [],
        estados: [],
        cuentas: [],
        isBuscando: true,
        pagina: 1,
        porPagina: 100,
        /** Only the answer to the last search counts, whatever order they come in. */
        turno: 0,
    }),
    computed: {
        filtradas() {
            return this.estado === "" ? this.cuentas : this.cuentas.filter(({ status }) => mismoEstado(status, this.estado));
        },
        titulo() {
            return this.isBuscando ? "Buscando…" : `${this.filtradas.length} ${this.filtradas.length === 1 ? "cuenta" : "cuentas"}`;
        },
        paginas() {
            return this.porPagina === 0 ? 1 : Math.max(1, Math.ceil(this.filtradas.length / this.porPagina));
        },
        visibles() {
            return this.porPagina === 0 ? this.filtradas : this.filtradas.slice((this.pagina - 1) * this.porPagina, this.pagina * this.porPagina);
        },
        botonesEstado() {
            return [
                { value: "", label: "Todos", count: this.cuentas.length },
                ...this.estados.filter(({ value }) => value !== "").map(({ value, label }) => ({ value, label, count: this.cuentas.filter(({ status }) => mismoEstado(status, value)).length })),
            ];
        },
    },
    mounted() {
        this.cargarListas();
        this.buscar();
    },
    methods: {
        estadoDe,

        async cargarListas() {
            const respuesta = await api.post("getInitialSearch", {}, { quiet: true });
            this.naturalezas = respuesta.naturalezas ?? [];
            this.estados = respuesta.estados ?? [];
        },

        async buscar() {
            const mio = ++this.turno;
            const filtros = { ...this.filtros };
            this.isBuscando = true;
            const respuesta = await api.post("getDataSearch", filtros, { quiet: true });
            if (mio !== this.turno) {
                return;
            }
            this.isBuscando = false;
            if (!respuesta.data) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            this.buscado = filtros;
            this.cuentas = respuesta.data;
            this.irA(1);
        },

        limpiar() {
            this.filtros = filtrosIniciales();
            this.estado = "";
            this.buscar();
        },

        elegirEstado(estado) {
            this.estado = estado;
            this.irA(1);
        },

        elegirPorPagina(cantidad) {
            this.porPagina = cantidad;
            this.irA(1);
        },

        /** Another page is read from its first row. */
        irA(pagina) {
            this.pagina = pagina;
            this.$el.querySelector(".ui-table-wrap")?.scrollTo(0, 0);
        },

        abrir(cuenta) {
            window.location.href = urlDeCuenta(cuenta.code);
        },

        /** Every account of the last search with the chosen status, made by the server. */
        excel() {
            if (this.filtradas.length) {
                openDocument(api.urlOf("excelBuscar"), { ...this.buscado, select_estado: this.estado });
            } else {
                alert({ title: "No puede exportar sin datos.", tone: "warning" });
            }
        },
    },
    template: `
        <app-frame @action="excel">
            <ui-search-page title="Buscar Cuentas NICSP" :loading="isBuscando" :results-title="titulo" :columns="COLUMNAS" :rows="visibles" empty="No se encontraron cuentas."
                :page="pagina" :pages="paginas" :per-page="porPagina" :per-page-options="PAGE_SIZES" @search="buscar" @clear="limpiar" @open="abrir" @page="irA" @per-page="elegirPorPagina">
                <template #note><ui-alert tone="info">Abra una cuenta con doble clic. «Con auxiliares» muestra las cuentas auxiliares y las mayores que tienen alguna debajo; «Todas» muestra el catálogo completo.</ui-alert></template>
                <template #filters>
                    <ui-input v-model="filtros.search_cuenta" label="Número de cuenta" type="search" inputmode="numeric" placeholder="Cualquier parte del número" />
                    <ui-input v-model="filtros.search_descripcion" class="ui-span-3" label="Nombre de la cuenta" type="search" placeholder="Cualquier parte del nombre" />
                    <ui-select v-model="filtros.select_naturaleza" label="Naturaleza" placeholder="Todas" :options="naturalezas" @update:model-value="buscar" />
                </template>
                <template #more-filters>
                    <ui-form-row>
                        <ui-segmented label="Estado" :model-value="estado" :options="botonesEstado" @update:model-value="elegirEstado" />
                        <ui-segmented v-model="filtros.select_tipo_catalogo" label="Tipo de catálogo" :options="CATALOGOS" @update:model-value="buscar" />
                    </ui-form-row>
                </template>
                <template #cell-status="{ row }"><ui-status v-bind="estadoDe(row.status)" /></template>
            </ui-search-page>
        </app-frame>`,
});
