import { formatNumber,cleanFormatNumber } from "../../utils/generales.js";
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

            strFecha:new Date().toISOString().split("T")[0],
            strNumero:"",
            intTipoActo:"",
            intTipoAcuerdo:"",
            strDescripcion:"",
            intConsecutivo:"",
            objValores:{
                "inicial":{"valor":0,"valor_formato":"$0"},
                "adicion":{"valor":0,"valor_formato":"$0"},
                "reduccion":{"valor":0,"valor_formato":"$0"},
                "traslado":{"valor":0,"valor_formato":"$0"},
            },
            strArchivo:"",
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }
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
                    const formData = new FormData();
                    
                    const data = {
                        "id":vue.intConsecutivo,
                        "tipo_acto":vue.intTipoActo,
                        "tipo_acuerdo":vue.intTipoAcuerdo,
                        "fecha":vue.strFecha,
                        "numero":vue.strNumero,
                        "descripcion":vue.strDescripcion,
                        "inicial":vue.objValores.inicial.valor,
                        "adicion":vue.objValores.adicion.valor,
                        "reduccion":vue.objValores.reduccion.valor,
                        "traslado":vue.objValores.traslado.valor,
                    }
                    formData.append("data",JSON.stringify(data));
                    formData.append("archivo",vue.strArchivo);
                    //vue.isLoading = true;
                    const response = await fetch(base_url+"/Presupuesto/Procesos/ActoAdministrativo/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    //vue.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        const vigencia = objData.vigencia;
                        const id = objData.id;
                        /* setTimeout(function(){
                            window.location.href=`${base_url}/ccp-rpVisualizar.php?is=${id}&vig=${vigencia}`;
                        },1500); */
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
        },

        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
        },

        uploadFile:function(event){
            this.strArchivo = event.target.files[0];
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");