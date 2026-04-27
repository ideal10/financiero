import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
const app = {
    components:{
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
        "app-button":Button
    },

    data() {
        return {
            isLoading:false,
            isModalTercero:false,
            isModalFuente:false,

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrData:[],

            //Filtros
            strBuscar:"",
            strFechaFinal:new Date().toISOString().split("T")[0],
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],

            //Variables
            objTercero:{cedulanit:"",nombre:""},
            objFuente:{nombre:"",codigo:""},
            strEgreso:"",
            arrDetalle:[],
        }
    },

    async mounted() {
        this.getSearch();
    },

    methods: {

        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",strBuscar);

            this.isLoading = true;
            const response = await fetch(base_url+"/Informes/Presupuesto/AsignacionParametrosIngreso/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData;
        },

        save: async function(){

            const vueObj = this;
            Swal.fire({
                title:"¿Estás seguro de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Informes/Presupuesto/AsignacionParametrosIngreso/guardar",{method:"POST",body:JSON.stringify(vueObj.arrData)});
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if(objData.status){
                        vueObj.getSearch();
                        Swal.fire("Guardado",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
    },
}

const App = Vue.createApp(app);
App.mount("#myapp");
