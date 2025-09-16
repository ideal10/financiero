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
            txtNombreRuta: '',
            /* Vista */
            arrConsecutivos: [],
            intCodigo: '',
            txtEstado: 'N',
            /* Buscar */
            txtSearch: '',
            arrRutas: [],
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
        async save() {
            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");

            if (result.isConfirmed) {
                const formData = new FormData();
                const data = {
                    nombre_ruta: String(this.txtNombreRuta),
                    estado: "S"
                };

                formData.append("data", JSON.stringify(data));

                const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Rutas/save",{method:"POST",body:formData});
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
        async getDataSearch(intPagina=1) {
            this.isLoading = true;
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("search", this.txtSearch);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Rutas/getDataSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrRutas = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async cambiaEstado(id, estado, index) {
            const formData = new FormData();
            formData.append("id", id);
            formData.append("estado", estado);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Rutas/actualizaEstado",{method:"POST", body:formData});
            const objData = await response.json();

            if (objData.status) {
                this.arrRutas[index].estado = estado == 'S' ? 'N' : 'S';
            }
        },

        redireccionVer(id) {
            window.location.href=base_url+'/servicios-publicos/recursos/rutas/ver/'+id;
        },
        /* --------------------------
            MÉTODOS VER
        --------------------------- */

        async getDataVer() {
            if (this.$refs.intConsecutivo.value <= 0) {
                return false;
            }
            this.isLoading = true;
            this.intCodigo = this.$refs.intConsecutivo.value;
            const formData = new FormData();
            formData.append("id", this.intCodigo);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Rutas/getDataVer",{method:"POST", body:formData});
            const objData = await response.json();
            this.txtNombreRuta = objData.ruta.nombre;
            this.txtEstado = objData.ruta.estado;
            this.arrConsecutivos = objData.consecutivos;
            this.isLoading = false;
        },

        async update() {
            const vue = this;
            const result = await mostrarConfirmacion("actualizar", "actualizar");

            if (result.isConfirmed) {
                const formData = new FormData();
                const data = {
                    id: this.intCodigo,
                    nombre_ruta: this.txtNombreRuta,
                };
                formData.append("data", JSON.stringify(data));

                const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Rutas/update",{method:"POST",body:formData});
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

        nextItem:function(type){
            let id = this.$refs.intConsecutivo.value;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+"/ServiciosPublicos/Recursos/Rutas/ver/"+id;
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