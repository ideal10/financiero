/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Buscar.
 *
 * The search answers every account at once, as the legacy screen did; the
 * table draws them in blocks of ROWS_PER_BLOCK as the list is scrolled, so a
 * large chart does not fill the page with thousands of rows at once.
 */
const ROWS_PER_BLOCK = 200;
const CONTROLLER_URL = base_url + "/Contabilidad/Recursos/CatalogoCuentas";

const app = {
    data() {
        return {
            isLoading: false,
            txtSearchCuenta: "",
            txtSearchDescripcion: "",
            selectSearchNaturaleza: "",
            selectSearchEstado: "",
            selectSearchTipoCatalogo: "1",
            arrNaturalezas: [],
            arrEstados: [],
            arrData: [],
            intVisibles: ROWS_PER_BLOCK,
        };
    },

    computed: {
        arrVisibles() {
            return this.arrData.slice(0, this.intVisibles);
        },
    },

    mounted() {
        this.getInitialSearch();
        this.getSearch();
    },

    methods: {
        filters() {
            const formData = new FormData();
            formData.append("search_cuenta", this.txtSearchCuenta);
            formData.append("search_descripcion", this.txtSearchDescripcion);
            formData.append("select_naturaleza", this.selectSearchNaturaleza);
            formData.append("select_estado", this.selectSearchEstado);
            formData.append("select_tipo_catalogo", this.selectSearchTipoCatalogo);
            return formData;
        },

        async getInitialSearch() {
            const response = await fetch(CONTROLLER_URL + "/getInitialSearch", { method: "POST" });
            const objData = await response.json();
            this.arrNaturalezas = objData.naturalezas;
            this.arrEstados = objData.estados;
        },

        async getSearch() {
            this.isLoading = true;
            const response = await fetch(CONTROLLER_URL + "/getDataSearch", { method: "POST", body: this.filters() });
            const objData = await response.json();
            this.arrData = objData.data;
            this.intVisibles = ROWS_PER_BLOCK;
            if (this.$refs.tabla) {
                this.$refs.tabla.scrollTop = 0;
            }
            this.isLoading = false;
        },

        showMore(event) {
            const container = event.target;
            if (this.intVisibles < this.arrData.length && container.scrollTop + container.clientHeight >= container.scrollHeight - 300) {
                this.intVisibles += ROWS_PER_BLOCK;
            }
        },

        isAuxiliar(item) {
            return item.type == "Auxiliar" || item.type == "AUXILIAR";
        },

        view(code) {
            window.location.href = base_url + "/contabilidad/recursos/catalogo-cuentas/ver/" + code;
        },

        async changeStatus(item, tipo) {
            let title = "";
            let msg = "";

            if (tipo == "0") {
                title = "desactivar";
                msg = "desactivar cuenta contable";
            } else if (tipo == "1") {
                title = "eliminar";
                msg = "eliminar  cuenta contable";
            }

            const result = await mostrarConfirmacion(msg, title);
            if (!result.isConfirmed) {
                return;
            }

            const formData = new FormData();
            formData.append("cuenta", item.code);
            formData.append("tipo", tipo);
            const response = await fetch(CONTROLLER_URL + "/cambioEstado", { method: "POST", body: formData });
            const objData = await response.json();

            if (objData.status) {
                await Swal.fire("Acción realizada con exito", msg, "success");
                if (tipo == "0") {
                    item.status = "N";
                } else {
                    this.getSearch();
                }
            } else {
                Swal.fire(objData.msg, "", "warning");
            }
        },

        exportExcel() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = CONTROLLER_URL + "/excelBuscar";
            for (const [name, value] of this.filters()) {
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

const App = Vue.createApp(app);
App.mount("#myapp");
