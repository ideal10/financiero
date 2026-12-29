/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Buscar.
 *
 * The search answers every account at once, as the legacy screen did; the
 * table draws them in blocks of ROWS_PER_BLOCK as the list is scrolled, so a
 * large chart does not fill the page with thousands of rows at once. The
 * status is filtered here, so its buttons can say how many there are in each.
 */
import { alert, mountScreen, openDocument } from "../../stylebook/index.js";
import { api, estadoDe, mismoEstado, urlDeCuenta } from "./catalogo_cuentas_comun.js";

const ROWS_PER_BLOCK = 200;

const COLUMNAS = [
    { key: "code", label: "Número", nowrap: true, fit: true },
    { key: "name", label: "Descripción" },
    { key: "type", label: "Tipo", align: "center", fit: true },
    { key: "nature", label: "Naturaleza", align: "center", fit: true },
    { key: "status", label: "Estado", align: "center", fit: true },
];

/** The cells in bold for a Mayor account. */
const CELDAS = ["cell-code", "cell-name", "cell-type", "cell-nature"];

const CATALOGOS = [{ value: "1", label: "Con auxiliares" }, { value: "2", label: "Todas" }];

/** CatalogoCuentasFilters::fromInput(), without the status. */
const filtrosIniciales = () => ({ search_cuenta: "", search_descripcion: "", select_naturaleza: "", select_tipo_catalogo: "1" });

mountScreen({
    data: () => ({
        COLUMNAS, CELDAS, CATALOGOS,
        filtros: filtrosIniciales(),
        /** The filters of what is on the table. */
        buscado: filtrosIniciales(),
        estado: "",
        naturalezas: [],
        estados: [],
        cuentas: [],
        isBuscando: true,
        /** How many rows are drawn. */
        cantidad: ROWS_PER_BLOCK,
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
        visibles() {
            return this.filtradas.slice(0, this.cantidad);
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

        esMayor: ({ type }) => type.toLowerCase() === "mayor",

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
            this.volverArriba();
        },

        limpiar() {
            this.filtros = filtrosIniciales();
            this.estado = "";
            this.buscar();
        },

        elegirEstado(estado) {
            this.estado = estado;
            this.volverArriba();
        },

        mostrarMas() {
            if (this.cantidad < this.filtradas.length) {
                this.cantidad += ROWS_PER_BLOCK;
            }
        },

        volverArriba() {
            this.cantidad = ROWS_PER_BLOCK;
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
                dense row-key="code" @search="buscar" @clear="limpiar" @open="abrir" @end="mostrarMas">
                <template #note><ui-alert tone="warning">Abra una cuenta con doble clic. «Con auxiliares» muestra las cuentas auxiliares y las mayores que tienen alguna debajo; «Todas» muestra el catálogo completo.</ui-alert></template>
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
                <template v-for="celda in CELDAS" :key="celda" #[celda]="{ row, value }"><strong v-if="esMayor(row)">{{ value }}</strong><template v-else>{{ value }}</template></template>
                <template #cell-status="{ row }"><ui-status v-bind="estadoDe(row.status)" /></template>
            </ui-search-page>
        </app-frame>`,
});
