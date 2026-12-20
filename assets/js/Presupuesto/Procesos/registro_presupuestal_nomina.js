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

            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            arrBotones:[],
            errores:{},
            arrData:[],
            strBuscar:"",

            /* Variables */
            arrTerceros:[],
            arrBancos:[],
            arrDetalle:[],
            strFecha:new Date().toISOString().split("T")[0],
            strContrato:"",
            objCdp:{ codigo:"", fecha:"",solicita:"",nombre:"" },
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
    },

    methods: {
        save:async function(){
            const vue =this;

            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const data = {
                        "cdp":vue.objCdp.codigo,
                        "cdp_vigencia":vue.objCdp.vigencia,
                        "cdp_saldo":vue.objCdp.saldo,
                        "contrato":vue.strContrato,
                        "fecha":vue.strFecha,
                        "detalle":vue.arrDetalle,
                        "objeto":vue.objCdp.nombre,
                    }
                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Presupuesto/Procesos/RegistroPresupuestal/guardar",{method:"POST",body:JSON.stringify(data)});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        const vigencia = objData.vigencia;
                        const id = objData.id;
                        setTimeout(function(){
                            window.location.href=`${base_url}/presupuesto/procesos/registro-presupuestal/ver/${id}?vigencia=${vigencia}`;
                        },1500);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                        vue.errores = objData.errores ? objData.errores : {};
                    }
                }
            });
        },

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
            this.objCdp = data;
            this.arrDetalle = data.terceros;
            this.isModalCdpNomina = false;
        }
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$viewFormatNumber = viewFormatNumber;
App.mount("#myapp");