import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import { formatNumber, cleanFormatNumber, openWindow } from "../../utils/generales.js";
const app = {
    components: {
        "multiselect": Multiselect,
        "multiselect-option": MultiselectOption,
        "app-button": Button
    },

    data() {

        let vigenciaActual = new Date().getFullYear();
        let vigencias = [vigenciaActual, vigenciaActual - 1];

        // Primer día del mes actual
        const fechaInicial = new Date();
        fechaInicial.setDate(1);
        const strFechaInicial = fechaInicial.toISOString().split("T")[0];

        // Último día del mes actual
        const fechaFinal = new Date(fechaInicial.getFullYear(), fechaInicial.getMonth() + 1, 0);
        const strFechaFinal = fechaFinal.toISOString().split("T")[0];

        return {
            currentController: null,

            isLoading: false,
            isModalTercero: false,
            isModalCuentasBancarias: false,

            //Paginación
            intPagina: 1,
            intInicioPagina: 1,
            intTotalPaginas: 1,
            intTotalBotones: 1,
            intTotalResultados: 0,
            selectPorPagina: 25,
            arrData: [],
            arrVigencias: vigencias,

            //Filtros
            strBuscar: "",
            strFechaFinal: new Date().toISOString().split("T")[0],
            strFechaInicial: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strCodigo: "",
            strTercero: "",

            //Variables
            selectDestino: "",
            selectTipo: "T",
            selectRetenciones: "",
            arrMeses: [],
            arrRetenciones: [],
            arrConsecutivos: [],
            errores: {},
            objForm: {
                consecutivo: "",
                fecha_inicial:strFechaInicial,
                fecha_final:strFechaFinal,
                fecha: new Date().toISOString().split("T")[0],
                forma: "transferencia",
                banco: { cuenta_banco: "", nombre: "" },
                tercero: { cedulanit: "", nombre: "" },
                concepto: "",
                retenciones: [],
                mes: new Date().getMonth() + 1,
                vigencia: new Date().getFullYear(),
            },
        }
    },

    async mounted() {
        const intPageVal = this.$refs.pageType.value;
        if (intPageVal == 2) {
            this.getDatos();
        } else if (intPageVal == 3) {
            this.getSearch(1, "buscar");
        } else {
            this.getDatosIniciales();
        }
    },

    methods: {
        save: async function () {
            const vue = this;
            this.objForm["total_pago"] = this.totalPago;

            Swal.fire({
                title: "¿Estás segur@ de guardar?",
                text: "",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "No, cancelar"
            }).then(async function (result) {
                if (result.isConfirmed) {

                    vue.isLoading = true;
                    const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/guardar", { method: "POST", body: JSON.stringify(vue.objForm) });
                    const objData = await response.json();
                    vue.isLoading = false;

                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        setTimeout(function () {
                            window.location.href = base_url + "/tesoreria/pagos/terceros/ver/" + objData.id;
                        }, 1500);
                    } else {
                        vue.errores = objData.errores ? objData.errores : [];
                        Swal.fire("Error", objData.msg, "error");
                    }
                }
            });
        },

        getDatos: async function () {
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo", codigo);
            formData.append("tipo_egreso", this.intTipoEgreso);
            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/getDatos", { method: "POST", body: formData });
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                this.objForm = objData.data;
                this.arrMeses = objData.meses;
                this.arrConsecutivos = objData.consecutivos;
            } else {
                window.location.href = base_url + "/tesoreria/pagos/terceros/ver/" + objData.consecutivo;
            }
        },

        getDatosIniciales: async function () {
            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/getDatosIniciales");
            const objData = await response.json();
            this.isLoading = false;
            this.arrRetenciones = objData.retenciones;
            this.arrMeses = objData.meses;

        },

        selectItem: function (data, type = "") {
            if (type == "tercero") {
                this.objForm.tercero = data;
                this.isModalTercero = false;
            } else if (type == "bancos") {
                this.objForm.banco = data;
                this.isModalCuentasBancarias = false;
            }
        },

        getSearch: async function (intPagina = 1, tipoBusqueda = "buscar", inputBusqueda = "") {

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas", this.selectPorPagina);
            formData.append("pagina", this.intPagina);
            formData.append("fecha_inicial", this.strFechaInicial);
            formData.append("fecha_final", this.strFechaFinal);
            formData.append("codigo", this.strCodigo);
            formData.append("tercero", this.strTercero);
            formData.append("tipo", tipoBusqueda);
            formData.append("buscar", strBuscar);

            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/getBuscar", { method: "POST", body: formData });
            const objData = await response.json();
            this.isLoading = false;

            this.arrData = objData.data;
            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;

            this.getBotones();
        },

        getBotones: function () {
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        addItem: function () {
            const vueContext = this;
            const arrSelectRet = this.selectRetenciones.split("-");
            if (this.selectRetenciones == "") {
                this.objForm.retenciones = JSON.parse(JSON.stringify(this.filterRetenciones));
            } else {
                if (vueContext.objForm.retenciones.length > 0) {
                    let flag = true;
                    for (let i = 0; i < vueContext.objForm.retenciones.length; i++) {
                        const element = vueContext.objForm.retenciones[i];

                        if (element.codigo == arrSelectRet[1] && element.sigla == arrSelectRet[0]) {
                            flag = false;
                            break;
                        }
                    }
                    if (flag) {
                        vueContext.objForm.retenciones.push(
                            vueContext.filterRetenciones.filter(e => e.codigo == arrSelectRet[1] && e.sigla == arrSelectRet[0])[0]
                        );
                    }
                } else {
                    vueContext.objForm.retenciones.push(
                        vueContext.filterRetenciones.filter(e => e.codigo == arrSelectRet[1] && e.sigla == arrSelectRet[0])[0]
                    );
                }
            }

            this.calcular();
        },

        delItem: function (codigo) {
            let index = this.objForm.retenciones.findIndex(e => e.codigo == codigo);
            this.objForm.retenciones.splice(index, 1);
            this.calcular();
        },

        calcular: async function () {
            if (this.currentController) {
                this.currentController.abort();
            }

            this.currentController = new AbortController();
            const { signal } = this.currentController;

            this.isLoading = true;
            const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/calcular", { method: "POST", body: JSON.stringify(this.objForm), signal });
            const objData = await response.json();
            this.isLoading = false;

            this.objForm.retenciones = objData;
        },

        showTab: function (tab) {
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab - 1].classList.add("active");
            tabsContent[tab - 1].classList.add("active")
        },

        nextItem: function (type) {
            let id = this.objForm.consecutivo;
            let index = this.arrConsecutivos.findIndex(function (e) { return e.id == id });
            if (type == "next" && this.arrConsecutivos[++index]) {
                id = this.arrConsecutivos[index++].id;
            } else if (type == "prev" && this.arrConsecutivos[--index]) {
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href = base_url + '/tesoreria/pagos/terceros/ver/' + id;
        },

        pdf: function (id) {
            window.open(base_url + "/tesoreria/pagos/terceros/pdf/" + id, '_blank');
        },

        view: function (id) {
            window.location.href = base_url + '/tesoreria/pagos/terceros/ver/' + id;
        },

        del: function (id) {
            const vueObj = this;
            Swal.fire({
                title: "¿Esta seguro de anular?",
                text: "",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "Sí, anular",
                cancelButtonText: "No, cancelar"
            }).then(async function (result) {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append("id", id);
                    vueObj.isLoading = true;
                    const response = await fetch(base_url + "/Tesoreria/Pagos/PagoTerceros/PagoTerceros/delDatos", { method: "POST", body: formData });
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if (objData.status) {
                        Swal.fire("Guardado", objData.msg, "success");
                        vueObj.getSearch(vueObj.intPagina, "buscar");
                    }
                }
            });
        },
    },

    computed: {
        filterRetenciones: function () {
            try {
                const vueContext = this;
                const retenciones = this.arrRetenciones.filter(function (e) {
                    return e.destino == vueContext.selectDestino &&
                        vueContext.selectTipo == (vueContext.selectTipo == "T" ? e.todo : e.sigla);
                });

                return retenciones;
            } catch (error) {
                console.log(error);
                return [];
            }

        },

        totalPago: function () {
            try {
                let total = 0;
                const retenciones = this.objForm.retenciones.length > 0 ? this.objForm.retenciones : [];
                for (let i = 0; i < retenciones.length; i++) {
                    const ret = retenciones[i];

                    for (let j = 0; j < ret.detalle.length; j++) {
                        total += parseFloat(ret.detalle[j].valor);
                    }
                }

                return total;
            } catch (error) {
                console.log(error);
                return 0;
            }
        }
    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
