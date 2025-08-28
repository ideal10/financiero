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
            /* Crear */
            selectRangoConsumo: '',
            selectPeriodoFacturacion: '',
            checkCobroInterses: false,
            floatPorcentajeInteres: 0,
            floatPorcentajeAcuerdo: 0,
            /* Vista */
            /* Buscar */
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            // this.getInitialSearch();
        }else if(intPageVal == 3){
            
        }else{
            this.getInitialData();
        }
    },
    methods: {
        /* --------------------------
            MÉTODOS PARA CREAR
        --------------------------- */
        async getInitialData() {
            const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Parametros/getData",{method:"POST"});
            const objData = await response.json();
            if (objData.parametros) {
                this.selectRangoConsumo = objData.parametros.rango_consumo;
                this.selectPeriodoFacturacion = objData.parametros.periodo_facturado;
                this.checkCobroInterses = objData.parametros.aplica_interes == 'S' ? true : false;
                this.floatPorcentajeInteres = objData.parametros.porcentaje;
                this.floatPorcentajeAcuerdo = objData.parametros.porcentaje_acuerdo_pago;
            }
        },

        async save () {
            const vue = this;
            const result = await mostrarConfirmacion("guardar", "guardar");
            if (result.isConfirmed) {
                const formData = new FormData();
                const data = {
                    id: 1,
                    rango_consumo: this.selectRangoConsumo,
                    periodo_facturacion: this.selectPeriodoFacturacion,
                    check_cobro_interes: this.checkCobroInterses == true ? "S" : "N",
                    porcentaje_interes: parseFloat(this.floatPorcentajeInteres),
                    porcentaje_acuerdo: parseFloat(this.floatPorcentajeAcuerdo)
                };
    
                formData.append("data", JSON.stringify(data));
                const response = await fetch(base_url+"/ServiciosPublicos/Recursos/Parametros/save",{method:"POST",body:formData});
                const objData = await response.json();
                if(objData.status) {
                    vue.errores = [];
                    Swal.fire("Guardado",objData.msg,"success");
                } else {
                    Swal.fire("Error",objData.msg,"error");
                    vue.errores = objData.errores;
                }
            }
        },
      
        /* --------------------------
            MÉTODOS BUSCAR
        --------------------------- */
    
        /* --------------------------
            MÉTODOS VER
        --------------------------- */
       
        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");