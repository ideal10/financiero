import Button from "../../Components/button.js";

const app = {
    components: {
        "app-button": Button
    },

    data() {

        return {
            /* General */
            isLoading: false,
            paginaActual: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            selectPorPagina: 25,
            /* Crear */
            txtCuenta: '',
            txtDescripcion: '',
            selectNaturaleza: '',
            selectTipo: '',
            /* Buscar */
            txtSearchCuenta: '',
            txtSearchDescripción: '',
            selectSearchEstado: '',
            selectSearchNaturaleza: '',
            selectSearchTipoCatalogo: '1',
            arrData: [],
            arrNaturalezas: [],
            arrEstados: [],
            /* Vista */
            intConsecutivo: 0,
            arrConsecutivos: [],
            /* Buscar */
            arrData: [], arrDataCopy: [],
        }
    },

    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 2) {
            this.getView();
        } else if (intPageVal == 3) {
            this.getInitialSearch();
            this.getSearch();
        } else {

        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        async validaCuentaContable() {
            if (this.txtCuenta == '') {
                return false;
            }

            let formData = new FormData();
            formData.append("cuenta", this.txtCuenta);
            const response = await fetch(base_url + "/Contabilidad/Recursos/CatalogoCuentas/validaCuenta", { method: "POST", body: formData });
            const objData = await response.json();

            if (objData.status) {
                this.selectNaturaleza = objData.naturaleza;
                this.selectTipo = objData.tipo;
            } else {
                Swal.fire(objData.msg, "", "warning");
                this.txtCuenta = "";
            }
        },

        view: function (id) {
            window.location.href = base_url + '/contabilidad/recursos/catalogo-cuentas/ver/' + id;
        },

        async save() {
            if (this.txtCuenta == "" || this.txtDescripcion == "" || this.selectNaturaleza == "" || this.selectTipo == "") {
                Swal.fire("Todos los campos con (*) son obligatorios", "", "warning");
                return false;
            }

            const result = await mostrarConfirmacion("guardar esta cuenta contable", "guardar");
            if (result.isConfirmed) {
                let formData = new FormData();
                formData.append("cuenta", this.txtCuenta);
                formData.append("descripcion", this.txtDescripcion);
                formData.append("naturaleza", this.selectNaturaleza);
                formData.append("tipo", this.selectTipo);
                const response = await fetch(base_url + "/Contabilidad/Recursos/CatalogoCuentas/save", { method: "POST", body: formData });
                const objData = await response.json();

                Swal.fire(objData.msg, "", objData.status ? "success" : "warning");

                if (objData.status) {
                    setTimeout(() => {
                        this.view(this.txtCuenta);
                    }, 1500);
                }
            }
        },

        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        async getInitialSearch() {
            const response = await fetch(base_url + "/Contabilidad/Recursos/CatalogoCuentas/getInitialSearch", { method: "POST" });
            const objData = await response.json();
            this.arrNaturalezas = objData.naturalezas;
            this.arrEstados = objData.estados;
        },

        async getSearch(intPagina = 1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("search_cuenta", this.txtSearchCuenta);
            formData.append("search_descripcion", this.txtSearchDescripción);
            formData.append("select_naturaleza", this.selectSearchNaturaleza);
            formData.append("select_estado", this.selectSearchEstado);
            formData.append("select_tipo_catalogo", this.selectSearchTipoCatalogo);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(base_url + "/Contabilidad/Recursos/CatalogoCuentas/getDataSearch", { method: "POST", body: formData });
            const objData = await response.json();
            this.arrData = objData.data;
            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async changeStatus(data, tipo, index) {
            let title = "";
            let msg = "";

            if (tipo == '0') {
                title = "desactivar";
                msg = "desactivar cuenta contable";
            } else if (tipo == '1') {
                title = "eliminar";
                msg = "eliminar  cuenta contable";
            }

            let cuenta = data.cuenta;
            const result = await mostrarConfirmacion(msg, title);

            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append("cuenta", cuenta);
                formData.append("tipo", tipo);
                const response = await fetch(base_url + "/Contabilidad/Recursos/CatalogoCuentas/cambioEstado", { method: "POST", body: formData });
                const objData = await response.json();

                if (objData.status) {
                    await Swal.fire("Acción realizada con exito", msg, "success");
                    tipo == 0 ? this.arrData[index].estado = 'N' : this.getSearch(this.paginaActual);
                } else {
                    Swal.fire(objData.msg, "", "warning");
                }
            }
        },

        async exportExcel() {
            let urlExport = "";
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            urlExport = base_url + "/Contabilidad/Recursos/CatalogoCuentas/excelBuscar";
            form.action = urlExport;
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        /* --------------------------
            MÉTODOS VER
        --------------------------- */
        async getView() {
            const cuenta = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("cuenta", cuenta);
            const response = await fetch(base_url + "/Contabilidad/Recursos/CatalogoCuentas/getInitialView", { method: "POST", body: formData });
            const objData = await response.json();
            if (objData.status) {
                this.txtCuenta = cuenta;
                this.txtDescripcion = objData.data.nombre;
                this.selectNaturaleza = objData.data.naturaleza;
                this.selectTipo = objData.data.tipo;
            } else {
                Swal.fire(objData.msg, "", "warning");
            }
        },

        async update() {
            if (this.txtCuenta == "" || this.txtDescripcion == "" || this.selectNaturaleza == "" || this.selectTipo == "") {
                Swal.fire("Todos los campos con (*) son obligatorios", "", "warning");
                return false;
            }

            const result = await mostrarConfirmacion("actualizar datos de la cuenta contable", "actualizar");
            if (result.isConfirmed) {
                let formData = new FormData();
                formData.append("cuenta", this.txtCuenta);
                formData.append("descripcion", this.txtDescripcion);
                formData.append("naturaleza", this.selectNaturaleza);
                const response = await fetch(base_url + "/Contabilidad/Recursos/CatalogoCuentas/update", { method: "POST", body: formData });
                const objData = await response.json();

                Swal.fire(objData.msg, "", objData.status ? "success" : "warning");
            }
        },

        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        formatInputNumberArray(index, conFormato, sinFormato) {
            this.arrItems[index][conFormato] = formatNumber(this.arrItems[index][conFormato]);
            this.arrItems[index][sinFormato] = this.arrItems[index][conFormato].replace(/[^0-9.]/g, "");
        },
    },
}

const App = Vue.createApp(app);
App.mount("#myapp");