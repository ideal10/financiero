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

            dependencia: '',
            bpin: '',
            fuente: '',
            indicadorProducto: '',
            nombreProyecto: '',
            meta: '',
            subprograma: '',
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
            console.log(this.arrEstructuraPresupuestal);
            this.isLoading = false;
        },

        armarRubro: async function() {
            this.arrEstructuraPresupuestal.forEach((element, index) => {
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
        },

        showAtributos: async function(item) {
            this.informacionRubro = item.rubro;
            this.bpin = item.bpin_proyecto;
            this.fuente = item.codigo_fuente;
            this.indicadorProducto = item.indicador_producto;
            this.nombreProyecto = item.nombre_proyecto;
            this.meta = item.codigo_meta;
            this.dependencia = item.dependencia;
            this.subprograma = item.sub_programa;
            await this.getValorPresupuesto();
            this.isModalAtributos = true;
        },

        getValorPresupuesto: async function() {
            this.isLoading = true;
            let formData = new FormData();
            formData.append("bpin", this.bpin);
            formData.append("vigencia", this.vigencia);
            formData.append("fuente", this.fuente);
            formData.append("indicador_producto", this.indicadorProducto);
            formData.append("medio_pago", this.situacionFondos);
            const response = await fetch(base_url+"/Presupuesto/Procesos/InversionInicial/getValorPresupuesto",{method:"POST",body:formData});
            const objData = await response.json();
            if (objData.data_presupuesto != false) {
                this.valorPresupuesto = objData.data_presupuesto.valor_presupuesto;
                this.valorPresupuestoFormat = formatNumber(objData.data_presupuesto.valor_presupuesto);
                this.codigoVigenciaGasto = objData.data_presupuesto.vigencia_gasto;
                this.codigoPoliticaPublica = objData.data_presupuesto.politicas_publicas;
            } else {
                this.valorPresupuesto = this.valorPresupuestoFormat = '0';
                this.codigoVigenciaGasto = "1";
                this.codigoPoliticaPublica = '1';
            }
           
            this.isLoading = false;
        },

        saveAtributos: async function() {
            let formData = new FormData();
            formData.append("bpin", this.bpin);
            formData.append("dependencia", this.dependencia);
            formData.append("vigencia", this.vigencia);
            formData.append("nombre_proyecto", this.nombreProyecto);
            formData.append("fuente", this.fuente);
            formData.append("medio_pago", this.situacionFondos);
            formData.append("valor", this.valorPresupuesto);
            formData.append("indicador_producto", this.indicadorProducto);
            formData.append("sub_programa", this.sub_programa);
            formData.append("meta", this.meta);
            formData.append("politica_publica", this.codigoPoliticaPublica);
            formData.append("vigencia_gasto", this.codigoVigenciaGasto);
            const response = await fetch(base_url+"/Presupuesto/Procesos/InversionInicial/saveAtributos",{method:"POST",body:formData});
            const objData = await response.json();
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