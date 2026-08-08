import { formatNumber,cleanFormatNumber,parseDecimal } from "../../../utils/generales.js";

const app = {
    data() {
        return {
            isLoading:false,
            intTipoLiquidacion:"",
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            listadoReporte: [],
        }
    },
    mounted() {
        this.tipoReporte = this.$refs.pageType.value;

    },
    methods: {
        
        
        generar: async function(){
            const data = {
                "fecha_inicial":this.strFechaInicial,
                "fecha_final":this.strFechaFinal,
                "tipo_reporte":this.intTipoLiquidacion,
            }
            
            this.isLoading = true;
            const response = await fetch(base_url+"/Contabilidad/Herramientas/EstadoComprobantes/LiquidacionesSinRecaudo/getReporte",{method:"POST",body:JSON.stringify(data)});
            const objData = await response.json();  
            this.isLoading = false;    
            if (objData.status) {
                this.listadoReporte = objData.reporte;
                
            } else {

                Swal.fire(objData.msg, "", "warning");
            }
        },
    },
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.config.globalProperties.$parseDecimal = parseDecimal;
App.mount("#myapp");
