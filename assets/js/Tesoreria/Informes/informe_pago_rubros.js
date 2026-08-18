import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import { formatNumber,cleanFormatNumber,openWindow } from "../../utils/generales.js";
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

    },

    methods: {

        selectItem:function(data,type=""){
            if(type =="tercero"){
                this.objTercero = data;
                this.isModalTercero = false;
            }
        },

        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",strBuscar);

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Informes/InformePagoRubros/getBuscar",{method:"POST",body:formData});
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

        generar: async function(){
            const formData = new FormData();
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("egreso",this.strEgreso);
            formData.append("tercero",this.objTercero.cedulanit);
            formData.append("fuente",this.objFuente.codigo);

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Informes/InformePagoRubros/generar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrDetalle = objData;
        },

        exportData:function(tipo){
            if(this.arrDetalle.length == ""){
                Swal.fire("Atención!","Debe generar el informe antes de exportar.","warning");
                return false;
            }


            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action = base_url+"/Tesoreria/Informes/InformePagoRubros/exportar";

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            addField("fecha_inicial",this.strFechaInicial);
            addField("fecha_final",this.strFechaFinal);
            addField("egreso",this.strEgreso);
            addField("tercero",this.objTercero.cedulanit);
            addField("tipo",tipo);

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
