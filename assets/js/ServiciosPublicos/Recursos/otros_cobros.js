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
            dependencia: '',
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
            otroCobroId: '',
            arrConsecutivos: [],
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
            this.arrServicios = objData.servicios;
            this.isLoading = false;
        },

        setDatosServicio() {
            
            if (this.codigoServicio == "") {
                this.dependenciaServicio = "";
                return false;
            }

            const servicioEncontrado = this.arrServicios.find(servicio => servicio.id === this.codigoServicio);
            this.dependencia = servicioEncontrado.dependencia;
        },

        async getDataCuentasPresupuestales() {
            if (!this.dependencia) {
                return false;
            }
        
            let formData = new FormData();
            formData.append("dependencia", this.dependencia);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/OtrosCobros/getCuentasPresupuestales",{method:"POST", body:formData});
            const objData = await response.json();
            this.arrCuentas = this.arrCuentasCopy = objData;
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
                    
                    setTimeout(function(){
                        vue.redireccionVer(objData.id);
                    },1500);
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
            const formData = new FormData();
            formData.append("id", id);
            formData.append("estado", estado);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/OtrosCobros/cambiaEstado",{method:"POST",body:formData});
            const objData = await response.json();

            if(objData.status) {
                this.arrData[key].estado = estado == 'A' ? 'I' : 'A';
            } else {
                Swal.fire("Error",objData.msg,"error");
            }
        },

        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/ServiciosPublicos/Recursos/OtrosCobros/excelBuscar"
            }else if(type=="pdf"){
                // urlExport = base_url+"/ServiciosPublicos/Procesos/Usuarios/pdfBuscar"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("data_otros_cobros",JSON.stringify(this.arrData));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        redireccionVer(id) {
            window.location.href=base_url+'/servicios-publicos/recursos/otros-cobros/ver/'+id;
        },
        /* --------------------------
            MÉTODOS VER
        --------------------------- */
        async getDataVer() {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }

            this.isLoading = true;
            this.otroCobroId = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("id", this.otroCobroId);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/OtrosCobros/getDataVer",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrConceptosContables = objData.conceptos_otros_cobros;
            this.arrServicios = objData.servicios;
            this.nombreCobro = objData.otro_cobro.nombre;
            this.valorCobro = objData.otro_cobro.valor_cobro;
            this.valorCobroFormato = formatNumber(objData.otro_cobro.valor_cobro);
            this.codigoServicio = objData.otro_cobro.servicio_id;
            this.checkEstado = objData.otro_cobro.estado == 'A' ? true : false;
            this.codigoConceptoContable = objData.otro_cobro.concepto_contable;
            this.cuentaPresupuestal = objData.otro_cobro.cuenta_presupuestal;
            this.nombreCuenta = objData.otro_cobro.nombre_cuenta_presupuestal;
            this.codigoFuente = objData.otro_cobro.fuente;
            this.nombreFuente = objData.otro_cobro.nombre_fuente;
            this.codigoCpc = objData.otro_cobro.cpc != '' ? objData.otro_cobro.cpc : '';
            this.nombreCpc = objData.otro_cobro.cpc != ''? objData.otro_cobro.nombre_cpc : '';
            this.clasificador = objData.otro_cobro.cpc != '' ? 3 : '';
            this.arrConsecutivos = objData.consecutivos;
            this.setDatosServicio();
            await this.getDataCuentasPresupuestales();
            this.isLoading = false;
        },

        async update () {
            const vue = this;
            const result = await mostrarConfirmacion("actualizar", "actualizar");

            if (result.isConfirmed) {
                const formData = new FormData();
                const data = {
                    codigo: parseInt(this.otroCobroId),
                    nombre: this.nombreCobro,
                    valor_cobro: parseFloat(this.valorCobro),
                    servicio: this.codigoServicio,
                    estado: this.checkEstado == true ? "A" : "I",
                    concepto_contable: this.codigoConceptoContable,
                    cuenta_presupuestal: this.cuentaPresupuestal,
                    fuente: this.codigoFuente,
                    cpc: this.codigoCpc,
                };

                formData.append("data", JSON.stringify(data));

                const response = await fetch(base_url+"/ServiciosPublicos/Recursos/OtrosCobros/update",{method:"POST",body:formData});
                const objData = await response.json();

                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Actualizado",objData.msg,"success");
                } else {
                    Swal.fire("Error",objData.msg,"error");
                    vue.errores = objData.errores;
                }
            }
        },

        nextItem:function(type){
            let id = this.otroCobroId;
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