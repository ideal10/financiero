import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber,openWindow } from "../../utils/generales.js";
const app = {
    components:{
        "app-button":Button
    },

    data() {
        return {
            isLoading:false,
            arrPdts:[],
            arrVigencias:[],
            arrLineas:[],
            arrDetalle:[],
            intPdt:"",
            intLinea:"",
            intVigencia:new Date().getFullYear(),
        }
    },

    async mounted() {
        this.getDatosIniciales();
    },

    methods: {

        getDatosIniciales:async function(){
            const response = await fetch(base_url+"/Planeacion/Reportes/SeguimientoPdt/getDatosIniciales");
            const objData = await response.json();
            this.arrPdts = objData;
        },

        getLineas: async function() {
            let indice = this.arrPdts.findIndex(item => item.id === this.intPdt);
            let vigenciaInicial = parseInt(this.arrPdts[indice].vigencia_inicial);
            this.arrVigencias = [
                {
                    periodo:vigenciaInicial,
                    msg1:"Ejecución física",
                    msg2:"Avance físico",
                    msg3:"Explicación del valor",
                },
                {
                    periodo:vigenciaInicial + 1,
                    msg1:"Ejecución física",
                    msg2:"Avance físico",
                    msg3:"Explicación del valor",
                },
                {
                    periodo:vigenciaInicial + 2,
                    msg1:"Ejecución física",
                    msg2:"Avance físico",
                    msg3:"Explicación del valor",
                },
                {
                    periodo:vigenciaInicial + 3,
                    msg1:"Ejecución física",
                    msg2:"Avance físico",
                    msg3:"Explicación del valor",
                },
            ];


            this.arrLineas = [];
            this.intLinea = "";
            if (this.intPdt == "") {
                return false;
            }

            let formData = new FormData();
            formData.append("id", this.intPdt);
            const response = await fetch(base_url+"/Planeacion/Reportes/SeguimientoPdt/getLineas",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrLineas = objData.lineas_estrategicas;
        },

        generar: async function(){
            const obj = {
                "pdt":this.intPdt,
                "vigencia":this.intVigencia,
                "linea":this.intLinea
            }
            const formData = new FormData();
            formData.append("data",JSON.stringify(obj));
            const response = await fetch(base_url+"/Planeacion/Reportes/SeguimientoPdt/generar",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDetalle = objData;
        },

        showTab:function(tab){
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("active");
            tabsContent[tab-1].classList.add("active")
        },
    },
    computed:{
        vigenciasSeleccionadas:function(){
            const vigencias = this.arrVigencias;
            const detalle = this.arrDetalle;
            const periodos = detalle.length > 0 ? detalle[0].meta.periodos : [];
            const resultado = [];
            periodos.forEach(e => {
                resultado.push(vigencias.filter(function(v){return e == v.periodo})[0]);
            });
            return resultado;
        }
    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
