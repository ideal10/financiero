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

            /* Cabecera */
            arrDependencias: [],
            codigoDependencia: '',
            situacionFondos: 'CSF',
            arrVigenciasGasto: [],
            codigoVigenciaGasto: '1',
            arrVigencias: [],
            vigencia: '',

            /* Detalle */
            arrCatalogo: [],
            arrCuentas: [],

            /* Modal fuentes */
            arrFuentes: [],
            arrFuentesCopy: [],
            isModalFuentes: false,
            searchFuente: '',

            /* Modal atributos */
            isModalAtributos: false,
            valorPresupuesto: '0',
            valorPresupuestoFormat: '0',

            /* Informacion de rubro */
            informacionRubro: '',
            codigoCuenta: '',
            codigoFuente: '',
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
            const response = await fetch(base_url+"/Presupuesto/Procesos/GastosInicial/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrVigenciasGasto = objData.vigencias_gasto;
            this.arrVigencias = objData.vigencias;
            this.isLoading = false;
        },

        cambioSeleccion: function() {
            this.arrCuentas = this.arrCatalogo = this.arrFuentes = this.arrFuentesCopy = [];
        },

        getCatalogoCuentas: async function() {
            if (this.codigoDependencia == "" || this.situacionFondos == "" || this.codigoVigenciaGasto == "" || this.vigencia == "") {
                Swal.fire("Campos incompletos","Todos los campos con * son obligatorios","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("codigo_dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Procesos/GastosInicial/getCatalogoCuentas",{method:"POST",body:formData});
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
            const response = await fetch(base_url+"/Presupuesto/Procesos/GastosInicial/getPresupuestoInicialIngresos",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCuentas = objData.arr_cuentas;
        },

        getFuentesPorRubro: async function(cuenta) {
            if (this.codigoDependencia == "" || this.situacionFondos == "" || this.codigoVigenciaGasto == "" || this.vigencia == "") {
                Swal.fire("Campos incompletos","Todos los campos con * son obligatorios","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("cuenta", cuenta);
            formData.append("codigo_dependencia", this.codigoDependencia);
            formData.append("situacion_fondo", this.situacionFondos);
            formData.append("codigo_vigencia_gasto", this.codigoVigenciaGasto);
            formData.append("vigencia", this.vigencia);
            const response = await fetch(base_url+"/Presupuesto/Procesos/GastosInicial/getValoresPorFuentes",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrFuentes = this.arrFuentesCopy = objData.arr_fuentes;
            this.isLoading = false;
            this.codigoCuenta = cuenta;
            this.informacionRubro = 'Rubro: ' +  cuenta;
            this.isModalFuentes = true;
        },

        async searchModal(type) {
            if (type == 'fuentes') {
                this.arrFuentes = filterArray(this.arrFuentesCopy, this.searchFuente);
            }
        },

        async getAtributosPorRubroYFuente(item) {
            this.codigoFuente = item.codigo;
            this.informacionRubro = "Rubro: " + this.codigoCuenta + " - " + this.codigoFuente;
            this.valorPresupuesto = item.valor_fuente;
            this.valorPresupuestoFormat = formatNumber(item.valor_fuente);
            this.isModalAtributos = true;
        },

        guardar: async function() {
            let formData = new FormData();
            formData.append("dependencia", this.codigoDependencia);
            formData.append("situacion_fondo", this.situacionFondos);
            formData.append("vigencia_gasto", this.codigoVigenciaGasto);
            formData.append("vigencia", this.vigencia);
            formData.append("cuenta", this.codigoCuenta);
            formData.append("fuente", this.codigoFuente);
            formData.append("valor_presupuesto", this.valorPresupuesto);
            const response = await fetch(base_url+"/Presupuesto/Procesos/GastosInicial/guardar",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status) {
                this.getValoresCuentas();
                this.getFuentesPorRubro(this.codigoCuenta);
                Swal.fire("Guardado",objData.msg,"success");
                this.isModalAtributos = false;
                this.informacionRubro = 'Rubro: ' +  this.codigoCuenta;;
            } else {
                Swal.fire("Error",objData.msg,"error");
            }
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

        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");