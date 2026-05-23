import { formatNumber,cleanFormatNumber,parseDecimal } from "../../utils/generales.js";

const app = {
    data() {
        return {
            isLoading:false,
            tipoReporte:"",
            intCentroCosto:"",
            arrCentros:[],
            totales:[],
            vigenciaActual:"",
            vigenciaAnterior:"",
            combinado:[],
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
        }
    },
    mounted() {
        this.tipoReporte = this.$refs.pageType.value;
        this.getDatosIniciales();
    },
    methods: {
        getDatosIniciales: async function(){
            this.isLoading = true;
            const response = await fetch(base_url+"/Contabilidad/Reportes/EstadosFinancieros/getDatosIniciales");
            const objData = await response.json();   
            this.isLoading = false; 

            this.arrCentros = objData;
        },
        
        generar: async function(){
            const data = {
                "centro":this.intCentroCosto,
                "fecha_inicial":this.strFechaInicial,
                "fecha_final":this.strFechaFinal,
                "tipo_reporte":this.tipoReporte,
            }
            
            this.isLoading = true;
            const response = await fetch(base_url+"/Contabilidad/Reportes/EstadosFinancieros/getReporte",{method:"POST",body:JSON.stringify(data)});
            const objData = await response.json();  
            this.isLoading = false;    
            
            this.combinado = objData.combinado;
            this.totales = objData.totales;
            this.vigenciaActual = objData.vigencia_actual;
            this.vigenciaAnterior = objData.vigencia_anterior;
        },
    },
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.config.globalProperties.$parseDecimal = parseDecimal;
App.mount("#myapp");
