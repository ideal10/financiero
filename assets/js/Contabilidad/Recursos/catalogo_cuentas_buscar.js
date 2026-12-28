/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Buscar.
 *
 * The search answers every account at once, as the legacy screen did; the
 * table draws them in blocks of ROWS_PER_BLOCK as the list is scrolled, so a
 * large chart does not fill the page with thousands of rows at once. The
 * status is filtered here, so its buttons can say how many there are in each.
 */
import { pantallaComun } from "../../Tesoreria/pantalla_comun.js";

const ROWS_PER_BLOCK = 200;
const urlBase = base_url + "/Contabilidad/Recursos/CatalogoCuentas/";

/** CatalogoCuentasFilters::fromInput(), without the status. */
const filtrosIniciales = () => ({ search_cuenta: "", search_descripcion: "", select_naturaleza: "", select_tipo_catalogo: "1" });

/** The database does not tell the case of a status apart. */
const tieneEstado = (item, estado) => item.status.toUpperCase() === estado.toUpperCase();

const app = {
    mixins: [pantallaComun(urlBase)],
    data() {
        return {
            arrCatalogos: [{ value: "1", label: "Con auxiliares" }, { value: "2", label: "Todas" }],
            objBuscar: filtrosIniciales(),
            /** The filters of what is on the table. */
            objBuscado: filtrosIniciales(),
            strEstado: "",
            arrNaturalezas: [],
            arrEstados: [],
            arrData: [],
            isBuscado: false,
            intVisibles: ROWS_PER_BLOCK,
        };
    },

    computed: {
        arrFiltradas() {
            return this.strEstado === "" ? this.arrData : this.arrData.filter((item) => tieneEstado(item, this.strEstado));
        },
        arrVisibles() {
            return this.arrFiltradas.slice(0, this.intVisibles);
        },
        arrBotonesEstado() {
            return [
                { value: "", label: "Todos", cantidad: this.arrData.length },
                ...this.arrEstados.filter(({ value }) => value !== "").map((estado) => ({ ...estado, cantidad: this.arrData.filter((item) => tieneEstado(item, estado.value)).length })),
            ];
        },
    },

    mounted() {
        this.getInitialSearch();
        this.getSearch();
    },

    methods: {
        async getInitialSearch() {
            const objData = await this.post("getInitialSearch");
            this.arrNaturalezas = objData.naturalezas ?? [];
            this.arrEstados = objData.estados ?? [];
        },

        /** Only the answer to the last search counts, whatever order they come in. */
        async getSearch() {
            const peticion = ++this.intPeticion;
            const filtros = { ...this.objBuscar };
            const objData = await this.post("getDataSearch", filtros);
            if (peticion !== this.intPeticion) {
                return;
            }
            this.isBuscado = true;
            if (!objData.data) {
                this.alerta(objData.msg);
                return;
            }
            this.objBuscado = filtros;
            this.arrData = objData.data;
            this.volverArriba();
        },

        limpiarBusqueda() {
            this.objBuscar = filtrosIniciales();
            this.strEstado = "";
            this.getSearch();
        },

        elegirEstado(estado) {
            this.strEstado = estado;
            this.volverArriba();
        },

        elegirCatalogo(catalogo) {
            this.objBuscar.select_tipo_catalogo = catalogo;
            this.getSearch();
        },

        volverArriba() {
            this.intVisibles = ROWS_PER_BLOCK;
            this.$refs.tabla.scrollTop = 0;
        },

        showMore(event) {
            const container = event.target;
            if (this.intVisibles < this.arrFiltradas.length && container.scrollTop + container.clientHeight >= container.scrollHeight - 300) {
                this.intVisibles += ROWS_PER_BLOCK;
            }
        },

        view(code) {
            window.location.href = base_url + "/contabilidad/recursos/catalogo-cuentas/ver/" + encodeURIComponent(code);
        },

        exportExcel() {
            if (!this.arrFiltradas.length) {
                this.alerta("No puede exportar sin datos.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + "excelBuscar";
            for (const [name, value] of Object.entries({ ...this.objBuscado, select_estado: this.strEstado })) {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = name;
                input.value = value;
                form.appendChild(input);
            }
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
};

Vue.createApp(app).mount("#myapp");
