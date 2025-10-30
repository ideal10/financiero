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
            /* Vista */
            /* Buscar */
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
                // Swal.fire("Error","El campo banco no ha sido seleccionado","warning");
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
                    banco: this.selectBanco
                };

                vue.errores = [];
                const formData = new FormData();
                formData.append("data", JSON.stringify(data));

                const response = await fetch(base_url+"/ServiciosPublicos/Procesos/RecaudoAnticipo/save",{method:"POST",body:formData});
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
                    console.log(vue.errores);
                }
            }
        },
        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        async getDataBuscar(intPagina=1) {
            
        },

        redireccionVer(id) {
            window.location.href=base_url+'/servicios-publicos/procesos/usuarios/ver/'+id;
        },
        /* --------------------------
            MÉTODOS VER
        --------------------------- */
        async getDataVer() {
            
        },

        async update () {
            const vue = this;
            const result = await mostrarConfirmacion("actualizar", "actualizar");

            if (result.isConfirmed) {
                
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