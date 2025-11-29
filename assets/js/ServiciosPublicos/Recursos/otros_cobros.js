import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
const app = ({
    components: {
        "boton": Button,
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
    },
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
            nombreCobro: '',
            valorCobro: '0',
            valorCobroFormato: '0',
            checkEstado: true,
            codigoConceptoContable: '',
            arrConceptosContables: [],
            codigoServicio: '',
            arrServicios: [],

            isModalCuentas: false,
            searchCuentaPresupuestal: '',
            arrCuentas: [], arrCuentasCopy: [],
            cuentaPresupuestal: '',
            nombreCuenta: '',
            clasificador: '',

            isModalFuentes: false,
            searchFuente: '',
            arrFuentes: [],
            codigoFuente: '',
            nombreFuente: '',

            isModalCpc: false,
            arrCpc: [],
            searchCpc: '',
            codigoCpc: '',
            nombreCpc: '',

            /* Vista */

            /* Buscar */
            arrData: [],
            filtroBusqueda: '',
            filtroServicio: '',
            filtroEstado: '',
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getInitialDataSearch();
            this.getDataBuscar();
        }else if(intPageVal == 2){
            this.getDataVer();
        }else{
            this.getDataCrear();
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        async getDataCrear() {
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/OtrosCobros/getDataCrear",{method:"POST"});
            const objData = await response.json();
            this.arrConceptosContables = objData.conceptos_otros_cobros;
            this.arrCuentas = this.arrCuentasCopy = objData.cuentas_presupuestales;
            this.arrServicios = objData.servicios;
            this.isLoading = false;
        },

        async getDataFuentes(intPagina=1) {
            this.isLoading = true;
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("search", this.searchFuente);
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
            let ultimoDigito = this.cuentaPresupuestal.slice(-1);
            let formData = new FormData();
            formData.append("search", this.searchCpc);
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

        async searchModal(type) {
            if (type == 'cuenta') {
                this.arrCuentas = filterArray(this.arrCuentasCopy, this.txtSearchCuenta);
            }
        },

        async selectItem(type, data) {
            if (type == 'cuenta') {
                this.cuentaPresupuestal = data.codigo;
                this.nombreCuenta = data.nombre;
                this.clasificador = parseInt(data.clasificador);
                this.isModalCuentas = false;
                this.arrCuentas = this.arrCuentasCopy;
            } else if (type == 'fuente') {
                this.codigoFuente = data.codigo_fuente;
                this.nombreFuente = data.nombre;
                this.searchFuente = "";
                this.isModalFuentes = false;
            } else if (type == 'cpc') {
                this.codigoCpc = data.codigo_cpc;
                this.nombreCpc = data.nombre;
                this.searchCpc = "";
                this.isModalCpc = false;
            }
        },

        async save() {
            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                const formData = new FormData();
                const data = {
                    nombre: this.nombreCobro,
                    valor_cobro: this.valorCobro,
                    servicio: this.codigoServicio,
                    estado: this.checkEstado == true ? "A" : "I",
                    concepto_contable: this.codigoConceptoContable,
                    cuenta_presupuestal: this.cuentaPresupuestal,
                    fuente: this.codigoFuente,
                    cpc: this.codigoCpc,
                };

                formData.append("data", JSON.stringify(data));

                const response = await fetch(base_url+"/ServiciosPublicos/Recursos/OtrosCobros/save",{method:"POST",body:formData});
                const objData = await response.json();

                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Guardado",objData.msg,"success");
                    
                    // setTimeout(function(){
                    //     vue.redireccionVer(objData.id);
                    // },1500);
                } else {
                    Swal.fire("Error",objData.msg,"error");
                    vue.errores = objData.errores;
                }
            }
        },
        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        getInitialDataSearch: async function() {
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/OtrosCobros/getInitialDataSearch",{method:"POST"});
            const objData = await response.json();
            this.arrServicios = objData.servicios;
            this.isLoading = false;
        },

        async getDataBuscar(intPagina=1) {
            this.isLoading = true;
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("filtro_busqueda", this.filtroBusqueda);
            formData.append("filtro_servicio", this.filtroServicio);
            formData.append("filtro_estado", this.filtroEstado);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/OtrosCobros/getDataBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async cambiaEstado(id, estado, key) {
            const vue = this;
            const result = await mostrarConfirmacion("anular", "anular");

            const formData = new FormData();
            formData.append("id", id);
            formData.append("estado", estado);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/OtrosCobros/desactivaUsuario",{method:"POST",body:formData});
            const objData = await response.json();

            //     if(objData.status) {
            //         Swal.fire("Actualizado",objData.msg,"success");
            //         vue.arrDataSearch[key].estado = 'N';
            //     } else {
            //         Swal.fire("Error",objData.msg,"error");
            //     }
        },

        async exportData(type) {
            // let urlExport ="";
            // const form = document.createElement("form");
            // form.method ="post";
            // form.target="_blank";
            // if(type=="excel"){
            //     urlExport = base_url+"/ServiciosPublicos/Procesos/Usuarios/excelBuscar"
            // }else if(type=="pdf"){
            //     // urlExport = base_url+"/ServiciosPublicos/Procesos/Usuarios/pdfBuscar"
            // }

            // form.action=urlExport;
            // function addField(name,value){
            //     const input = document.createElement("input");
            //     input.type="hidden";
            //     input.name=name;
            //     input.value = value;
            //     form.appendChild(input);
            // }
            // addField("data_usuarios",JSON.stringify(this.arrDataSearch));
            // document.body.appendChild(form);
            // form.submit();
            // document.body.removeChild(form);
        },

        redireccionVer(id) {
            window.location.href=base_url+'/servicios-publicos/recursos/otros-cobros/ver/'+id;
        },
        /* --------------------------
            MÉTODOS VER
        --------------------------- */
        async getDataVer() {
            // if (this.$refs.intConsecutivo.value <= 0) {
            //     return false;
            // }

            // this.isLoading = true;
            // this.intClienteId = this.$refs.intConsecutivo.value;
            // const formData = new FormData();
            // formData.append("clienteId", this.intClienteId);
            // const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Usuarios/getDataVer",{method:"POST",body:formData});
            // const objData = await response.json();
            // this.isLoading = false;
        },

        async update () {
            // const vue = this;
            // const result = await mostrarConfirmacion("actualizar", "actualizar");

            // if (result.isConfirmed) {
            //     const formData = new FormData();
            //     const data = {
            //     };

            //     formData.append("data", JSON.stringify(data));

            //     const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Usuarios/update",{method:"POST",body:formData});
            //     const objData = await response.json();

            //     if(objData.status) {
            //         vue.errores = [];
            //         Swal.fire("Actualizado",objData.msg,"success");
            //     } else {
            //         Swal.fire("Error",objData.msg,"error");
            //         vue.errores = objData.errores;
            //     }
            // }
        },

        nextItem:function(type){
            let id = this.intClienteId;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            this.redireccionVer(id);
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