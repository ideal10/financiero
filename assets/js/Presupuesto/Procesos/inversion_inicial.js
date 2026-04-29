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
            
            pdtId: '',
            arrPdts: [],
            vigencia: '',
            arrVigencias: [],
            codigoSeccionPresupuestal: '',
            arrSeccionesPresupuestales: [],
            codigoDependencia: '',
            arrDependencias: [],

            arrEstructuraPresupuestal: [],
            checkIndicadorProducto: true,
            checkMeta: true,

            isModalAtributos: false,
            informacionRubro: '',
            valorPresupuestoFormat: '0',
            valorPresupuesto: '0',
            situacionFondos: 'CSF',
            codigoVigenciaGasto: "1",
            arrVigenciasGasto: [],
            codigoPoliticaPublica: '1',
            arrPoliticasPublicas: [],
            detalleSectorial: '0',
            arrDetallesSectorial: [],
            sectorialGasto: '0',
            arrGastoSectorial: [],
            arrItem: [],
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
            const response = await fetch(base_url+"/Presupuesto/Procesos/InversionInicial/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrPdts = objData.pdts;
            this.arrVigencias = objData.vigencias;
            this.arrSeccionesPresupuestales = objData.secciones_presupuestales;
            this.arrDependencias = objData.dependencias;
            this.arrPoliticasPublicas = objData.politicas_publicas;
            this.arrVigenciasGasto = objData.vigencias_gasto;
            this.arrDetallesSectorial = objData.detalles_sectorial;
            this.isLoading = false;
        },

        getEstructuraPresupuestalPoai: async function() {
            if (this.pdtId == "" && this.vigencia == "") {
                Swal.fire("Campos incompletos","El campo plan de desarrollo territorial y vigencia es obligatorio","info");
                return false;
            }

            this.isLoading = true;
            let formData = new FormData();
            formData.append("pdt_id", this.pdtId);
            formData.append("vigencia", this.vigencia);
            formData.append("seccion_presupuestal", this.codigoSeccionPresupuestal);
            formData.append("dependencia", this.codigoDependencia);
            const response = await fetch(base_url+"/Presupuesto/Procesos/InversionInicial/getEstructuraPresupuestalPoai",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrEstructuraPresupuestal = objData.estructura_presupuestal;
            this.armarRubro();
            this.isLoading = false;
        },

        armarRubro: async function() {
            this.isLoading = true;
            let formData = new FormData();
            formData.append("vigencia", this.vigencia);
            formData.append("check_indicador", this.checkIndicadorProducto);
            formData.append("check_meta", this.checkMeta);
            formData.append("estructura_presupuestal", JSON.stringify(this.arrEstructuraPresupuestal));
            const response = await fetch(base_url+"/Presupuesto/Procesos/InversionInicial/getAllValoresPresupuesto",{method:"POST",body:formData});
            const objData = await response.json();

            this.arrEstructuraPresupuestal = objData.estructura_presupuestal;

            await this.arrEstructuraPresupuestal.forEach((element, index) => {
                let sector = element.sector;
                let programa = element.programa.substring(2, 4);
                let subprograma = element.sub_programa;
                let producto = element.producto.substring(4, 7);
                let indicadorProducto = element.indicador_producto.substring(7, 9);
                let bpin = element.bpin_proyecto;
                let meta = element.codigo_meta;
                let fuente = element.codigo_fuente;

                element.rubro = sector + "." + programa + "." + subprograma + "." + producto;

                if (this.checkIndicadorProducto == true) {
                    element.rubro += "." + indicadorProducto;
                }

                element.rubro += "-" + bpin;

                if (this.checkMeta == true) {
                    element.rubro += "-" + meta;
                }

                element.rubro += "-" + fuente;
            });
            
            this.isLoading = false;
        },

        showAtributos: async function(item) {
            this.informacionRubro = item.rubro;
            this.arrItem = item;
            const codigoSector = item.sector;
            await this.getSectoriales(codigoSector);
            await this.getValorPresupuesto();
            this.isModalAtributos = true;
        },

        async getSectoriales(codigoSector) {
            let filtroDetalleSectorial = "";
            let filtroGastoSectorial = "";

            if (codigoSector == 19) {
                filtroDetalleSectorial = "SALUD";
                filtroGastoSectorial = true;
            } else if (codigoSector == 22) {
                filtroDetalleSectorial = "EDUCACION";
                filtroGastoSectorial = false;
            } else {
                filtroDetalleSectorial = "NO APLICA";
                filtroGastoSectorial = false;
            }

            let formData = new FormData();
            formData.append("filtroDetalleSectorial", filtroDetalleSectorial);
            formData.append("filtroGastoSectorial", filtroGastoSectorial == true ? 1 : 0);
            const response = await fetch(base_url+"/Presupuesto/Procesos/InversionInicial/getSectores",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDetallesSectorial = objData.detalle_sectorial;
            this.arrGastoSectorial = objData.sectorial_gasto;
        },

        getValorPresupuesto: async function() {
            this.isLoading = false;
            let formData = new FormData();
            formData.append("bpin", this.arrItem['bpin_proyecto']);
            formData.append("vigencia", this.vigencia);
            formData.append("fuente", this.arrItem['codigo_fuente']);
            formData.append("indicador_producto", this.checkIndicadorProducto == true ? this.arrItem['indicador_producto'] : this.arrItem['producto']);
            formData.append("medio_pago", this.situacionFondos);
            formData.append("check_meta", this.checkMeta);
            formData.append("meta", this.arrItem['codigo_meta']);
            const response = await fetch(base_url+"/Presupuesto/Procesos/InversionInicial/getValorPresupuesto",{method:"POST",body:formData});
            const objData = await response.json();
            if (objData.data_presupuesto != false) {
                this.valorPresupuesto = objData.data_presupuesto.valor_presupuesto;
                this.valorPresupuestoFormat = formatNumber(objData.data_presupuesto.valor_presupuesto);
                this.codigoVigenciaGasto = objData.data_presupuesto.vigencia_gasto;
                this.codigoPoliticaPublica = objData.data_presupuesto.politicas_publicas;
                this.detalleSectorial = objData.data_presupuesto.detalle_sectorial;
                this.sectorialGasto = objData.data_presupuesto.sectorial_gasto;
            } else {
                this.valorPresupuesto = this.arrItem['valor_fuente'];
                this.valorPresupuestoFormat = formatNumber(this.arrItem['valor_fuente']);
                this.codigoVigenciaGasto = "1";
                this.codigoPoliticaPublica = '1';
                this.detalleSectorial = '0';
                this.sectorialGasto = '0';
            }
           
            this.isLoading = false;
        },

        saveAtributos: async function() {
            let formData = new FormData();
            formData.append("vigencia", this.vigencia);
            formData.append("medio_pago", this.situacionFondos);
            formData.append("valor", this.valorPresupuesto);
            formData.append("check_indicador", this.checkIndicadorProducto ? 1 : 0);
            formData.append("check_meta", this.checkMeta ? 1 : 0);
            formData.append("arr_item", JSON.stringify(this.arrItem));
            formData.append("politica_publica", this.codigoPoliticaPublica);
            formData.append("vigencia_gasto", this.codigoVigenciaGasto);
            formData.append("detalle_sectorial", this.detalleSectorial);
            formData.append("sectorial_gasto", this.sectorialGasto);
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Procesos/InversionInicial/saveAtributos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status) {        
                Swal.fire("Guardado",objData.msg,"success");
                this.isModalAtributos = false;
                this.getEstructuraPresupuestalPoai();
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

        formatCodigo:function(codigo, patron, separador = ".") {
            let posicion = 0;
            let resultado = [];

            for (let longitud of patron) {
                resultado.push(codigo.substr(posicion, longitud));
                posicion += longitud;
            }

            return resultado.join(separador);
        }
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");