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
            codigoSeccion: '',
            nombreSeccion: '',
            tipoEntidad: '',
            estadoSeccion: '',
            /* Vista */
            id: '',
            arrConsecutivos: [],
            /* Buscar */
            arrData: [],
            filtroBusqueda: '',
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getDataSearch();
        }else if(intPageVal == 2){
            this.getDataVer();
        }else{
            
        }
    },

    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        save: async function(){
            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                const formData = new FormData();
                const data = {
                    codigo: this.codigoSeccion,
                    nombre: this.nombreSeccion,
                    tipo_entidad: this.tipoEntidad,
                    estado: this.estadoSeccion
                };

                formData.append("data", JSON.stringify(data));

                const response = await fetch(base_url+"/Parametrizacion/Presupuesto/SeccionesPresupuestales/save",{method:"POST",body:formData});
                const objData = await response.json();

                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Guardado",objData.msg,"success");
                    setTimeout(function(){
                        // vue.redireccionVer(objData.id);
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
        getDataSearch: async function(intPagina=1) {
            // this.isLoading = true;
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("filtro_busqueda", this.filtroBusqueda);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            const response = await fetch(base_url+"/Parametrizacion/Presupuesto/SeccionesPresupuestales/getDataSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        redireccionVer: function(id) {
            window.location.href=base_url+'/parametrizacion/presupuesto/secciones-presupuestales/ver/'+id;
        },

        /* --------------------------
            MÉTODOS PARA VER
        --------------------------- */
        getDataVer: async function() {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }
            this.isLoading = true;
            this.id = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("id", this.id);
            const response = await fetch(base_url+"/Parametrizacion/Presupuesto/SeccionesPresupuestales/getDataVer",{method:"POST", body:formData});
            const objData = await response.json();
            this.codigoSeccion = objData.seccion.codigo_cuipo;
            this.nombreSeccion = objData.seccion.nombre;
            this.tipoEntidad = objData.seccion.entidad;
            this.estadoSeccion = objData.seccion.estado;
            this.arrConsecutivos = objData.consecutivos;
            this.isLoading = false;
        },

        update: async function() {
            const vue = this;
            const result = await mostrarConfirmacion("actualizar", "actualizar");

            if (result.isConfirmed) {
                const formData = new FormData();
                const data = {
                    id: this.id,
                    codigo: this.codigoSeccion,
                    nombre: this.nombreSeccion,
                    tipo_entidad: this.tipoEntidad,
                    estado: this.estadoSeccion
                };

                formData.append("data", JSON.stringify(data));

                const response = await fetch(base_url+"/Parametrizacion/Presupuesto/SeccionesPresupuestales/update",{method:"POST",body:formData});
                const objData = await response.json();

                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Guardado",objData.msg,"success");
                } else {
                    Swal.fire("Error",objData.msg,"error");
                    vue.errores = objData.errores;
                }
            }
        },
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        nextItem:function(type){
            let id = this.$refs.intConsecutivo.value;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+"/Parametrizacion/Presupuesto/SeccionesPresupuestales/ver/"+id;
        },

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