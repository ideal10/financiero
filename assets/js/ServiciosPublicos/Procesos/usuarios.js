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
            selectTab: 1,
            txtFecha: '',
            txtCodigoUsuario: '',
            selectTipoPredial: '',
            txtCodigoCatastral: '',
            selectHogarComunitario: '',
            selectEstadoServicio: '',
            txtDocumentoTercero: '',
            txtNombreTercero: '',
            txtCelularTercero: '',
            intTerceroId: '',
            isModalTercero: '',
            arrTerceros: [],
            txtSearchTercero: '',
            txtDireccionTercero: '',
            selectEstrato: '',
            arrEstratos: [],
            txtNombreBarrio: '',
            intBarrioId: '',
            arrBarrios: [], arrBarriosCopy: [],
            isModalBarrios: false,
            txtSearchBarrio: '',
            txtNombreRuta: '',
            intRutaId: '',
            arrRutas: [], arrRutasCopy: [],
            isModalRutas: false,
            txtSearchRuta: '',
            intSecuenciaRuta: '',
            txtDireccion: '',
            arrServiciosAsignados: [],
            arrClases: [],
            /* Vista */
            intClienteId: 0,
            arrConsecutivos: [],
            /* Buscar */
            txtSearchCodUsuario: '',
            txtSearchDireccion: '',
            selectEstado: '',
            arrDataSearch: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getDataEstratos();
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
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Usuarios/getDataCrear",{method:"POST"});
            const objData = await response.json();
            this.txtCodigoUsuario = objData.codigo_usuario;
            this.arrEstratos = objData.estratos;
            this.arrBarrios = this.arrBarriosCopy = objData.barrios;
            this.arrRutas = this.arrRutasCopy = objData.rutas;
            this.arrClases = objData.clases;
            this.arrServiciosAsignados = objData.servicios;
            this.isLoading = false;
        },

        async getDataTerceros(intPagina=1) {
            this.isLoading = true;
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("search", this.txtSearchTercero);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Usuarios/getDataTercero",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrTerceros = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
            this.isModalTercero = true;
        },

        async searchModal(type) {
            if (type == 'barrio') {
                this.arrBarrios = filterArray(this.arrBarriosCopy, this.txtSearchBarrio);
            } else if (type == 'ruta') {
                this.arrRutas = filterArray(this.arrRutasCopy, this.txtSearchRuta);
            }
        },

        async selectItem(type, data) {
            if (type == 'barrio') {
                this.txtNombreBarrio = data.nombre;
                this.intBarrioId = data.id;
                this.isModalBarrios = false;
                this.arrBarrios = this.arrBarriosCopy;
                this.txtSearchBarrio = "";
            } else if (type == 'ruta') {
                this.txtNombreRuta = data.nombre;
                this.intRutaId = data.id;
                this.isModalRutas = false;
                this.arrRutas = this.arrRutasCopy;
                this.txtSearchRuta = "";
            } else if (type == 'tercero') {
                this.txtDocumentoTercero = data.cedulanit;
                this.txtNombreTercero = data.nombre;
                this.txtDireccionTercero = data.direccion;
                this.intTerceroId = data.id_tercero;
                this.txtCelularTercero = data.celular;
                this.isModalTercero = false;
                this.txtSearchTercero = "";
            }
        },

        async save() {
            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                const formData = new FormData();
                const data = {
                    codigo_usuario: this.txtCodigoUsuario,
                    tipo_predial: parseInt(this.selectTipoPredial),
                    codigo_catastral: this.txtCodigoCatastral,
                    fecha_creacion: this.txtFecha,
                    estado_servicio: this.selectEstadoServicio,
                    estrato: parseInt(this.selectEstrato),
                    barrio: parseInt(this.intBarrioId),
                    ruta: parseInt(this.intRutaId),
                    secuencia_ruta: parseInt(this.intSecuenciaRuta),
                    hogar_comunitario: parseInt(this.selectHogarComunitario),
                    tercero: parseInt(this.intTerceroId),
                    direccion: this.txtDireccion
                };

                formData.append("data", JSON.stringify(data));
                formData.append("data_servicios", JSON.stringify(this.arrServiciosAsignados));

                const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Usuarios/save",{method:"POST",body:formData});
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
        async getDataEstratos() {
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Usuarios/getDataEstratos",{method:"POST"});
            const objData = await response.json();
            this.arrEstratos = objData.estratos;
        },

        async getDataBuscar(intPagina=1) {
            this.isLoading = true;
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("search_usuario", this.txtSearchCodUsuario);
            formData.append("search_tercero", this.txtSearchTercero);
            formData.append("search_direccion", this.txtSearchDireccion);
            formData.append("search_estrato", this.selectEstrato);
            formData.append("search_estado", this.selectEstado);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Usuarios/getDataBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDataSearch = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async desactivar(clienteId, key) {
            const vue = this;
            const result = await mostrarConfirmacion("anular", "anular");

            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append("cliente_id", clienteId);
                const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Usuarios/desactivaUsuario",{method:"POST",body:formData});
                const objData = await response.json();

                if(objData.status) {
                    Swal.fire("Actualizado",objData.msg,"success");
                    vue.arrDataSearch[key].estado = 'N';
                } else {
                    Swal.fire("Error",objData.msg,"error");
                }
            }
        },

        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/ServiciosPublicos/Procesos/Usuarios/excelBuscar"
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
            addField("data_usuarios",JSON.stringify(this.arrDataSearch));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        redireccionVer(id) {
            window.location.href=base_url+'/servicios-publicos/procesos/usuarios/ver/'+id;
        },
        /* --------------------------
            MÉTODOS VER
        --------------------------- */
        async getDataVer() {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }

            this.isLoading = true;
            this.intClienteId = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("clienteId", this.intClienteId);
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Usuarios/getDataVer",{method:"POST",body:formData});
            const objData = await response.json();
            this.txtCodigoUsuario = objData.data_cliente.cod_usuario;
            this.selectTipoPredial = objData.data_cliente.tipo_predial;
            this.txtCodigoCatastral = objData.data_cliente.cod_catastral;
            this.txtFecha = objData.data_cliente.fecha_creacion;
            this.selectEstadoServicio = objData.data_cliente.estado_servicio;
            this.selectEstrato = objData.data_cliente.id_estrato;
            this.txtNombreBarrio = objData.data_cliente.nombre_barrio;
            this.intBarrioId = objData.data_cliente.id_barrio;
            this.txtNombreRuta = objData.data_cliente.nombre_ruta;
            this.intRutaId = objData.data_cliente.id_ruta;
            this.intSecuenciaRuta = objData.data_cliente.codigo_ruta;
            this.selectHogarComunitario = objData.data_cliente.hogar_comunitario;
            this.txtDocumentoTercero = objData.data_cliente.documento_tercero;
            this.txtNombreTercero = objData.data_cliente.nombre_tercero;
            this.intTerceroId = objData.data_cliente.id_tercero;
            this.txtDireccionTercero = objData.data_cliente.direccion_tercero;
            this.txtCelularTercero = objData.data_cliente.celular_tercero;
            this.txtDireccion = objData.data_cliente.direccion;
            this.arrEstratos = objData.estratos;
            this.arrBarrios = this.arrBarriosCopy = objData.barrios;
            this.arrRutas = this.arrRutasCopy = objData.rutas;
            this.arrClases = objData.clases;
            this.arrServiciosAsignados = objData.servicios;
            this.arrConsecutivos = objData.consecutivos;
            this.isLoading = false;
        },

        async update () {
            const vue = this;
            const result = await mostrarConfirmacion("actualizar", "actualizar");

            if (result.isConfirmed) {
                const formData = new FormData();
                const data = {
                    codigo_usuario: this.txtCodigoUsuario,
                    tipo_predial: parseInt(this.selectTipoPredial),
                    codigo_catastral: this.txtCodigoCatastral,
                    fecha_creacion: this.txtFecha,
                    estado_servicio: this.selectEstadoServicio,
                    estrato: parseInt(this.selectEstrato),
                    barrio: parseInt(this.intBarrioId),
                    ruta: parseInt(this.intRutaId),
                    secuencia_ruta: parseInt(this.intSecuenciaRuta),
                    hogar_comunitario: parseInt(this.selectHogarComunitario),
                    tercero: parseInt(this.intTerceroId),
                    direccion: this.txtDireccion
                };

                formData.append("cliente_id", this.intClienteId);
                formData.append("data", JSON.stringify(data));
                formData.append("data_servicios", JSON.stringify(this.arrServiciosAsignados));

                const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Usuarios/update",{method:"POST",body:formData});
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
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");