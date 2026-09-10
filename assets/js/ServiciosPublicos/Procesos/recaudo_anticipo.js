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
            txtFechaRecaudo: '',
            intClienteId: '',
            txtCodigoUsuario: '',
            txtDocumentoTercero: '',
            txtNombreTercero: '',
            txtDireccion: '',
            searchUsuario: '',
            searchTercero: '',
            searchDireccion: '',
            arrUsuarios: [],
            isModalUsuario: false,
            floatTarifaMensual: '0',
            intMesesAbonar: '',
            floatTotalAbonar: 0,
            selectMedioPago: '',
            selectBanco: '',
            arrBancos: [],
            motivo: '',
            /* Vista */
            intCodigo: 0,
            txtDescripcion: '',
            arrConsecutivos: [],
            floatAnticipoFacturado: 0,
            /* Buscar */
            arrDataSearch: [],
            intSearchId: '',
            txtSearchCodUsuario: '',
            txtSearchTercero: '',
            selectEstado: '',
        }
    },
    computed: {
        // total numérico
        totalAbonar() {
            const tarifa = parseFloat(this.floatTarifaMensual) || 0;
            const meses = parseFloat(this.intMesesAbonar) || 0;
            this.floatTotalAbonar = tarifa * meses;
            return tarifa * meses;
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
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
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/getDataCrear",{method:"POST"});
            const objData = await response.json();
            this.arrBancos = objData.bancos;
            this.isLoading = false;
        },

        async getUsuarios(intPagina=1) {
            this.isLoading = true;
            this.paginaActual = intPagina;

            let formData = new FormData();
            formData.append("search_usuario", this.searchUsuario);
            formData.append("search_tercero", this.searchTercero);
            formData.append("search_direccion", this.searchDireccion);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);

            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/getDataUsuarios",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrUsuarios = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
            this.isModalUsuario = true;
        },

        async getTarifaUsuario(clienteId) {
            let formData = new FormData();
            formData.append("cliente_id", clienteId);
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/getTarifaMensual",{method:"POST",body:formData});
            const objData = await response.json();
            this.floatTarifaMensual = objData.tarifa_mensual;
        },

        async selectItem(type, data) {
            if (type == 'usuario') {
                this.intClienteId = data.id;
                this.txtCodigoUsuario = data.cod_usuario;
                this.txtNombreTercero = data.cedulanit + ' - ' + data.nombre;
                this.txtDocumentoTercero = data.cedulanit;
                this.txtDireccion = data.direccion;
                this.getTarifaUsuario(data.id);
                this.isModalUsuario = false;
            }
        },

        async save() {
            if (this.selectMedioPago == 'banco' && this.selectBanco == "") {
                this.errores = {...this.errores, banco: ["El campo banco es obligatorio"]};
                return false;
            }

            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                const data = {
                    fecha_recaudo: this.txtFechaRecaudo,
                    cliente_id: this.intClienteId,
                    codigo_usuario: this.txtCodigoUsuario,
                    documento_tercero: this.txtDocumentoTercero,
                    tarifa_mensual: parseFloat(this.floatTarifaMensual),
                    meses_abonar: parseInt(this.intMesesAbonar),
                    total_abono: parseFloat(this.floatTotalAbonar),
                    medio_pago: this.selectMedioPago,
                    banco: this.selectBanco,
                    motivo: this.motivo
                };

                vue.errores = [];
                const formData = new FormData();
                formData.append("data", JSON.stringify(data));

                const response = await fetch(base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/save",{method:"POST",body:formData});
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
                    console.log(vue.errores);
                }
            }
        },
        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        async getDataBuscar(intPagina=1) {
            this.isLoading = true;
            this.paginaActual = intPagina;

            let formData = new FormData();
            formData.append("search_id", this.intSearchId);
            formData.append("search_usuario", this.txtSearchCodUsuario);
            formData.append("search_tercero", this.txtSearchTercero);
            formData.append("search_estado", this.selectEstado);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);

            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/getDataBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDataSearch = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async anular(id, key) {
            const vue = this;
            const result = await mostrarConfirmacion("anular", "anular");

            if (result.isConfirmed) {
                let formData = new FormData();
                formData.append("id", id);
                const response = await fetch(base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/anularAnticipo",{method:"POST",body:formData});
                const objData = await response.json();

                if(objData.status) {
                    Swal.fire("Actualizado",objData.msg,"success");
                    vue.arrDataSearch[key].estado = 'N';
                } else {
                    Swal.fire("Error",objData.msg,"error");
                }
            }
        },

        redireccionVer(id) {
            window.location.href=base_url+'/servicios-publicos/procesos/recaudo-anticipo/ver/'+id;
        },
        /* --------------------------
            MÉTODOS VER
        --------------------------- */
        async getDataVer() {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }

            // this.isLoading = true;
            this.intCodigo = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("anticipo_id", this.intCodigo);
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/getDataVer",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrBancos = objData.bancos;
            this.arrConsecutivos = objData.consecutivos;
            this.txtFechaRecaudo = objData.data.fecha;
            this.txtCodigoUsuario = objData.data.cod_usuario;
            this.txtNombreTercero = objData.data.nombre;
            this.txtDocumentoTercero = objData.data.cedulanit;
            this.txtDireccion = objData.data.direccion;
            this.floatTarifaMensual = objData.data.tarifa_mensual;
            this.intMesesAbonar = objData.data.meses_abonados;
            this.totalAbonar = objData.data.total_abono;
            this.selectMedioPago = objData.data.medio_pago;
            this.selectBanco = this.selectMedioPago == 'caja' ? '' : objData.data.cuenta_pago;
            this.floatAnticipoFacturado = objData.data.anticipo_facturado;
            this.txtDescripcion = objData.data.motivo;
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

        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/excelBuscar"
            }else if(type=="pdf"){
                urlExport = base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/pdfVer"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            if(type=="excel"){
                addField("data_anticipos",JSON.stringify(this.arrDataSearch));
            }else if(type=="pdf"){
                const data = {
                    consecutivo: this.intCodigo,
                    fecha_recaudo: this.txtFechaRecaudo,
                    codigo_usuario: this.txtCodigoUsuario,
                    documento_tercero: this.txtDocumentoTercero,
                    nombre_tercero: this.txtNombreTercero,
                    direccion: this.txtDireccion,
                    total_abono: parseFloat(this.floatTotalAbonar),
                    medio_pago: this.selectMedioPago,
                    banco: this.selectBanco,
                    descripcion: this.txtDescripcion
                };

                addField("data",JSON.stringify(data));
            }
            

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.config.globalProperties.formatFecha = formatFecha;
App.mount("#myapp");