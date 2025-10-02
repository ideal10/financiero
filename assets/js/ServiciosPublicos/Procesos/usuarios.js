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
            arrConsecutivos: [],
            /* Buscar */
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getInitialSearch();
        }else if(intPageVal == 2){
            this.getInitialView();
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
                this.isModalTercero = false;
                this.txtSearchTercero = "";
            }
        },

        async save() {
            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                const formData = new FormData();

            }
        },
        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */

        redireccionVer(id) {
            window.location.href=base_url+'/servicios-publicos/recursos/servicios/ver/'+id;
        },
        /* --------------------------
            MÉTODOS VER
        --------------------------- */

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
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");