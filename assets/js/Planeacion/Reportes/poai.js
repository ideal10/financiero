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
            /* Buscar */
            arrPdts: [],
            pdtId: '',
            arrVigencias: [],
            vigencia: '',
            arrLineasEstrategicas: [],
            arrDatosInforme: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getDatosInicialBuscar();
        }
    },

    methods: {
        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
        getDatosInicialBuscar: async function() {
            this.isLoading = true;
            let formData = new FormData();
            const response = await fetch(base_url+"/Planeacion/Reportes/Poai/getDatosInicialBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrPdts = objData.pdts;
            this.isLoading = false;
        },

        getVigenciasPdt: async function() {
            let indice = this.arrPdts.findIndex(item => item.id === this.pdtId);
            let vigenciaInicial = parseInt(this.arrPdts[indice].vigencia_inicial);
            this.arrVigencias = [
                vigenciaInicial,
                vigenciaInicial + 1,
                vigenciaInicial + 2,
                vigenciaInicial + 3,
            ];
        },

        getInformeSgp: async function() {
            if (this.pdtId == "" && this.vigencia == "") {
                Swal.fire("Campos incompletos","El campo plan de desarrollo territorial y vigencia es obligatorio","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("pdt_id", this.pdtId);
            formData.append("vigencia", this.vigencia);
            const response = await fetch(base_url+"/Planeacion/Reportes/Poai/getInformeSgp",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDatosInforme = objData.datos_reporte;
            this.isLoading = false;
        },
        
        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/Planeacion/Reportes/Poai/excelBuscar"
            }else if(type=="pdf"){
                // urlExport = base_url+"/ServiciosPublicos/Procesos/Usuarios/pdfBuscar"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("data",JSON.stringify(this.arrDatosInforme));
            addField("vigencia", this.vigencia);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");