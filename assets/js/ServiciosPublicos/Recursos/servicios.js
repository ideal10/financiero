import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
const app = ({
    components: {"boton": Button},
    data() {
        return {
            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            errores:[],
            /* Crear */
            intCodigo: '',
            txtNombreServicio: '',
            selectCentroCosto: '',
            arrCentroCostos: [],
            selectUnidadMedida: '',
            checkUsoMedidor: false,

            selectCargoFijo: '',
            selectConsumo: '',
            selectSubCargoFijo: '',
            selectSubConsumo: '',
            selectContribucion: '',
            selectInteresMoratorio: '',
            selectAcuerdoPago: '',
            selectAnticipo: '',

            arrCargoFijo: [],
            arrConsumo: [],
            arrSubCargoFijo: [],
            arrSubConsumo: [],
            arrContribucion: [],
            arrInteresMoratorio: [],
            arrAcuerdoPago: [],
            arrAnticipos: [],

            selectDependencia: '',
            arrDependencias: [],

            isModalCuentas: false,
            txtSearchCuenta: '',
            arrCuentas: [], arrCuentasCopy: [],
            txtCodigoCuenta: '',
            txtNombreCuenta: '',
            intClasificador: '',

            isModalFuentes: false,
            txtSearchFuente: '',
            arrFuentes: [],
            txtCodigoFuente: '',
            txtNombreFuente: '',

            isModalCpc: false,
            arrCpc: [],
            txtSearchCpc: '',
            txtCodigoCpc: '',
            txtNombreCpc: '',
            /* Vista */
            arrConsecutivos: [],
            /* Buscar */
            arrDataSearch: [], arrDataSearchCopy: [],
            txtSearch: '',
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getInitialSearch();
        }else if(intPageVal == 2){
            this.getInitialView();
        }else{
            this.getInitialData();
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        async getInitialData() {
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Servicios/getDataCreate",{method:"POST"});
            const objData = await response.json();
            this.arrCentroCostos = objData.centro_costos;
            this.arrCargoFijo = objData.conceptos_cargo_fijo;
            this.arrConsumo = objData.conceptos_consumo;
            this.arrSubCargoFijo = objData.conceptos_sub_cargo_fijo;
            this.arrSubConsumo = objData.conceptos_sub_consumo;
            this.arrContribucion = objData.conceptos_contribucion;
            this.arrInteresMoratorio = objData.conceptos_intereses;
            this.arrAcuerdoPago = objData.conceptos_acuerdo_pago;
            this.arrAnticipos = objData.conceptos_anticipos;
            this.arrDependencias = objData.dependencias;
            this.arrCuentas = this.arrCuentasCopy = objData.cuentas_presupuestales;
            this.isLoading = false;
        },

        async searchModal(type) {
            if (type == 'cuenta') {
                this.arrCuentas = filterArray(this.arrCuentasCopy, this.txtSearchCuenta);
            } else if (type == 'search') {
                this.arrDataSearch = filterArray(this.arrDataSearchCopy, this.txtSearch, ["id", "nombre"]);
            }
        },

        async getDataFuentes(intPagina=1) {
            this.isLoading = true;
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("search", this.txtSearchFuente);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Servicios/getDataFuentes",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrFuentes = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
            this.isModalFuentes = true;
        },

        async getDataCpc(intPagina=1) {
            this.isLoading = true;
            this.paginaActual = intPagina;
            let ultimoDigito = this.txtCodigoCuenta.slice(-1);
            let formData = new FormData();
            formData.append("search", this.txtSearchCpc);
            formData.append("ultimo_digito", ultimoDigito);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Servicios/getDataCpc",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCpc = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
            this.isModalCpc = true;
        },

        async selectItem(type, data) {
            if (type == 'cuenta') {
                this.txtCodigoCuenta = data.codigo;
                this.txtNombreCuenta = data.nombre;
                this.intClasificador = parseInt(data.clasificador);
                this.isModalCuentas = false;
                this.arrCuentas = this.arrCuentasCopy;
            } else if (type == 'fuente') {
                this.txtCodigoFuente = data.codigo_fuente;
                this.txtNombreFuente = data.nombre;
                this.txtSearchFuente = "";
                this.isModalFuentes = false;
            } else if (type == 'cpc') {
                this.txtCodigoCpc = data.codigo_cpc;
                this.txtNombreCpc = data.nombre;
                this.txtSearchCpc = "";
                this.isModalCpc = false;
            }
        },

        async save() {
            const intPageVal = this.$refs.pageType.value;
            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                const formData = new FormData();
                const data = {
                    codigo: parseInt(this.intCodigo),
                    nombre_servicio: this.txtNombreServicio.toUpperCase(),
                    centro_costo: this.selectCentroCosto,
                    unidad_medida: this.selectUnidadMedida,
                    check_uso_medidor: this.checkUsoMedidor == true ? "S" : "N",
                    cargo_fijo: this.selectCargoFijo,
                    consumo: this.selectConsumo,
                    sub_cargo_fijo: this.selectSubCargoFijo,
                    sub_consumo: this.selectSubConsumo,
                    contribucion: this.selectContribucion,
                    interes_moratorio: this.selectInteresMoratorio,
                    acuerdo_pago: this.selectAcuerdoPago,
                    anticipo: this.selectAnticipo,
                    dependencia: this.selectDependencia,
                    cuenta_presupuestal: this.txtCodigoCuenta,
                    codigo_fuente: this.txtCodigoFuente,
                    codigo_cpc: this.txtCodigoCpc
                };

                formData.append("data", JSON.stringify(data));
                formData.append("intPageVal", intPageVal);

                const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Servicios/save",{method:"POST",body:formData});
                const objData = await response.json();

                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Guardado",objData.msg,"success");
                    if (intPageVal == 1) {
                        setTimeout(function(){
                            vue.redireccionVer(objData.id);
                        },1500);
                    }
                } else {
                    Swal.fire("Error",objData.msg,"error");
                    vue.errores = objData.errores;
                }
            }
        },
        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        async getInitialSearch() {
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Servicios/getDataSearch",{method:"POST"});
            const objData = await response.json();
            this.arrDataSearch = this.arrDataSearchCopy = objData.data;
            this.isLoading = false;
        },

        async anular(codigo) {
            const result = await mostrarConfirmacion("anular", "anular");

            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append("codigo", codigo);

                const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Servicios/anular",{method:"POST",body:formData});
                const objData = await response.json();

                if (objData.status) {
                    Swal.fire("Anulado",objData.msg,"success");
                    let item = this.arrDataSearch.find(obj => obj.id === codigo);
                    if (item) {
                        item.estado = "N";
                    }
                } else {
                    Swal.fire("Error",objData.msg,"error");
                }
            }
        },

        redireccionVer(id) {
            window.location.href=base_url+'/servicios-publicos/recursos/servicios/ver/'+id;
        },
        /* --------------------------
            MÉTODOS VER
        --------------------------- */
        async getInitialView() {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }
            this.isLoading = true;
            this.intCodigo = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("codigo", this.intCodigo);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Servicios/getDataView",{method:"POST",body:formData});
            const objData = await response.json();
            await this.getInitialData();
            this.txtNombreServicio = objData.data.nombre;
            this.selectCentroCosto = objData.data.cc;
            this.selectUnidadMedida = objData.data.unidad_medida;
            this.checkUsoMedidor = objData.data.tarifa_medidor == "S" ? true : false;
            this.selectCargoFijo = objData.data.cargo_fijo;
            this.selectConsumo = objData.data.consumo;
            this.selectSubCargoFijo = objData.data.subsidio_cf;
            this.selectSubConsumo = objData.data.subsidio_cs;
            this.selectContribucion = objData.data.contribucion;
            this.selectInteresMoratorio = objData.data.interes_moratorio;
            this.selectAcuerdoPago = objData.data.acuerdo_pago;
            this.selectAnticipo = objData.data.anticipo;
            this.selectDependencia = objData.data.dependencia;
            this.txtCodigoCuenta = objData.data.cuenta_presupuestal;
            this.txtNombreCuenta = objData.data.nombre_cuenta_presupuestal;
            this.intClasificador = objData.data.clasificador;
            this.txtCodigoFuente = objData.data.codigo_fuente;
            this.txtNombreFuente = objData.data.nombre_fuente;
            this.txtCodigoCpc = objData.data.codigo_cpc;
            this.txtNombreCpc = objData.data.nombre_cpc;
            this.arrConsecutivos = objData.consecutivos;
            this.isLoading = false;
        },

        nextItem:function(type){
            let id = this.intCodigo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+"/ServiciosPublicos/Recursos/Servicios/ver/"+id;
        },
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");