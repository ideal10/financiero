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
                "fecha_inicial" : this.strFechaInicial,
                "fecha_final" : this.strFechaFinal,
                "tipo_reporte" : this.intTipoLiquidacion,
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

        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/Contabilidad/Herramientas/EstadoComprobantes/LiquidacionesSinRecaudo/excelExportar"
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

            const data = {
                "fecha_inicial" : this.strFechaInicial,
                "fecha_final" : this.strFechaFinal,
                "tipo_reporte" : this.intTipoLiquidacion,
                "info_reporte" : this.listadoReporte
            }
            
            addField("data", JSON.stringify(data));

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.config.globalProperties.$parseDecimal = parseDecimal;
App.mount("#myapp");
