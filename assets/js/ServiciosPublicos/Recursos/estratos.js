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
            txtSearch: '',
            arrDataEstratos: [], arrDataEstratosCopy: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
        }else if(intPageVal == 3){
            this.getInitialSearch();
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
        async getInitialSearch() {
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Estratos/getDataBuscar",{method:"POST"});
            const objData = await response.json();
            this.arrDataEstratos = this.arrDataEstratosCopy = objData.data_estratos;
            this.isLoading = false;
        },

        async searchModal(type) {
            if (type=='search') {
                this.arrDataEstratos = filterArray(this.arrDataEstratosCopy, this.txtSearch, ["id", "nombre"]);
            } 
        },

        async cambioEstado(id, estado) {
            const formData = new FormData();
            formData.append("id", id);
            formData.append("estado", estado);
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Estratos/actualizaEstadoEstrato",{method:"POST", body:formData});
            const objData = await response.json();

            if (objData.status == false) {
                Swal.fire("Error",objData.msg,"error");
                setTimeout(function(){
                    window.location.reload();
                },1500)
            }
        },
        /* --------------------------
            MÉTODOS VER
        --------------------------- */
       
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