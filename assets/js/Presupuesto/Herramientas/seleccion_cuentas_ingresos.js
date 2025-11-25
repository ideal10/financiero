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
            /* Vista */
            /* Buscar */
            filtroBusqueda: '',
            codigoDependencia: '',
            arrDependencias: [],
            arrCuentas: [],
            isModalCreaCuentas: false,
            arrCuentasAuxiliares: [],
            rubro: '',
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getInitialDataSearch();
        }else if(intPageVal == 2){
            
        }else{
            
        }
    },

    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        getInitialDataSearch: async function() {
            this.isLoading = true;
            let formData = new FormData();
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasIngresos/getDataInitial",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.isLoading = false;
        },

        getCuentasIngresos: async function() {
            if (this.codigoDependencia == "") {
                Swal.fire("Campos incompletos","El campo dependencia es obligatorio","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("filtro_busqueda", this.filtroBusqueda);
            formData.append("codigo_dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasIngresos/getDataCuentas",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCuentas = objData.cuentas;
            this.isLoading = false;
        },

        getCuentasAuxiliares: async function(rubro) {
            if (this.codigoDependencia == "") {
                Swal.fire("Campos incompletos","El campo dependencia es obligatorio","info");
                return false;
            }

            this.isLoading = true;
            this.rubro = rubro;
            this.arrCuentasAuxiliares = [];
            let formData = new FormData();
            formData.append("rubro", rubro);
            formData.append("codigo_dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Herramientas/SeleccionCuentasIngresos/getCuentasAuxiliares",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCuentasAuxiliares = objData.cuentas_auxiliares;
            this.isLoading = false;
            this.isModalCreaCuentas = true;
        },

        agregaCuentaAuxiliar: function() {
            if (this.arrCuentasAuxiliares.length == 0) {
                this.arrCuentasAuxiliares.push({
                    rubro: this.rubro + '-' + '01',
                    nombre: ""
                });
            } else {
                const ultimoRubro = this.arrCuentasAuxiliares[this.arrCuentasAuxiliares.length - 1].rubro;
                const partes = ultimoRubro.split("-");
                const ultimoNumero = parseInt(partes[1], 10);
                const nuevoNumero = (ultimoNumero + 1).toString().padStart(2, "0");
                const nuevoRubro = `${partes[0]}-${nuevoNumero}`;
                this.arrCuentasAuxiliares.push({
                    rubro: nuevoRubro,
                    nombre: ""
                });
            }
        },

        eliminaCuentaAuxiliar: function(index) {
            this.arrCuentasAuxiliares.splice(index, 1);
        },

        /* --------------------------
            MÉTODOS PARA VER
        --------------------------- */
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