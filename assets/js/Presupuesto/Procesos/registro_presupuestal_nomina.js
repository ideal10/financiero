import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
const app = ({
    components:{
        "app-button":Button,
    },
    data() {
        return {
            /* Modales */
            isModalCdpNomina: false,
            isModalTercero:false,
            isModalBanco:false,

            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            arrBotones:[],
            errores:[],
            arrData:[],
            strBuscar:"",

            /* Variables */
            arrTerceros:[],
            arrBancos:[],
            arrDetalle:[],
            strFecha:new Date().toISOString().split("T")[0],
            strContrato:"",
            objCdp:{ codigo:"", fecha:"",solicita:"",nombre:"" },
            objTercero:{codigo:"",nombre:""},
            objBanco:{codigo:"",nombre:"",cuenta:""}
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
    },

    methods: {
        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            if (this.currentController) {
                this.currentController.abort();
            }
            this.currentController = new AbortController();
            const { signal } = this.currentController;

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_busqueda",tipoBusqueda);
            formData.append("fecha",this.strFecha);

            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Procesos/RegistroPresupuestal/getBuscar",{method:"POST",body:formData,signal});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
        },

        getBotones:function(){
            this.arrBotones = [];   
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        selectItem:function(data,type=""){
            if(type=="cdps_nomina"){
                this.objCdp = data;
                this.arrDetalle = data.terceros;
                this.isModalCdpNomina = false;
            }else if(type=="terceros"){
                this.objTercero = data;
                this.arrBancos = data.bancos;
                this.arrDetalle = data.detalle;
                this.isModalTercero = false;
            }else if(type=="bancos"){
                /* this.objBanco = data;
                this.isModalBanco = false; */
            }
        }
    },
    computed:{
        totalRp:function(){
            let total = 0;
            this.arrDetalle.forEach(e => {
                total+=parseFloat(e.valor);
            });
            return viewFormatNumber(total);
        }
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$viewFormatNumber = viewFormatNumber;
App.mount("#myapp");