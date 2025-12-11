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
            arrDependencias: [],
            codigoDependencia: '',
            situacionFondos: '',
            arrVigenciasGasto: [],
            codigoVigenciaGasto: '',
            arrVigencias: [],
            vigencia: '',
            arrCatalogo: [],
            arrCuentas: [],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 3){
            this.getDatosIniciales();
        }else if(intPageVal == 2){
            
        }else{
            
        }
    },

    methods: {
        getDatosIniciales: async function() {
            this.isLoading = true;
            let formData = new FormData();
            const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrVigenciasGasto = objData.vigencias_gasto;
            this.arrVigencias = objData.vigencias;
            this.isLoading = false;
        },

        cambioSeleccion: function() {
            this.arrCuentas = [];
            this.arrCatalogo = [];
        },

        getCatalogoCuentas: async function() {
            if (this.codigoDependencia == "" || this.situacionFondos == "" || this.codigoVigenciaGasto == "" || this.vigencia == "") {
                Swal.fire("Campos incompletos","Todos los campos con * son obligatorios","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("codigo_dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/getCatalogoCuentas",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCatalogo = ordenarArbol(objData.cuentas_mayores, objData.cuentas_auxiliares);
            await this.getValoresCuentas(); 
            this.isLoading = false;
        },

        getValoresCuentas: async function() {
            let formData = new FormData();
            formData.append("codigo_dependencia", this.codigoDependencia);
            formData.append("situacion_fondo", this.situacionFondos);
            formData.append("codigo_vigencia_gasto", this.codigoVigenciaGasto);
            formData.append("vigencia", this.vigencia);
            formData.append("arr_cuentas", JSON.stringify(this.arrCatalogo));
            const response = await fetch(base_url+"/Presupuesto/Procesos/IngresosInicial/getPresupuestoInicialIngresos",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCuentas = objData.arr_cuentas;
        },
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");