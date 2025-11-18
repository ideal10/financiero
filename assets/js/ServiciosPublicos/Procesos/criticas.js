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
            /* Buscar */
            tipoCriticaSeleccion: '',
            arrLecturas: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        async getCriticas() {
            if (this.tipoCriticaSeleccion == "") {
                Swal.fire("Información","Debes seleccionar un tipo de critica","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("tipo_critica", this.tipoCriticaSeleccion);
            const response = await fetch(base_url+"/ServiciosPublicos/Procesos/Criticas/getCriticas",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrLecturas = objData.criticas;
            this.isLoading = false;
        },

        async exportData(type) {
            if (this.arrLecturas.length == 0) {
                return false;
            }

            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/ServiciosPublicos/Procesos/Criticas/excelBuscar"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
    
            addField("data_lecturas",JSON.stringify(this.arrLecturas));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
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