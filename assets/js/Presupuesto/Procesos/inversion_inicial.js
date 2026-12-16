import { viewFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";
import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
const app = ({
    components: {
        "boton": Button,
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption
    },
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
            selectSectores:[],
            selectProgramas:[],
            selectProductos:[],
            selectIndicadores:[],
            arrSectores:[],
            arrProgramas:[],
            arrProductos:[],
            arrIndicadores:[],
            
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
            checkMeta: false,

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
            this.arrSectores = objData.sectores;
            this.arrProgramas = objData.programas;
            this.arrProductos = objData.productos;
            this.arrIndicadores = objData.indicadores;
            this.arrSeccionesPresupuestales = objData.secciones_presupuestales;
            this.arrDependencias = objData.dependencias;
            this.arrPoliticasPublicas = objData.politicas_publicas;
            this.arrVigenciasGasto = objData.vigencias_gasto;
            this.arrDetallesSectorial = objData.detalles_sectorial;
            this.checkMeta = Boolean(objData.flag_meta);
            this.isLoading = false;
        },

        getEstructuraPresupuestalPoai: async function() {
            if (this.pdtId == "" || this.vigencia == "") {
                Swal.fire("Campos incompletos","El campo plan de desarrollo territorial y vigencia es obligatorio","info");
                return false;
            }

            this.isLoading = true;
            let arrSectoresOpciones = this.selectSectores.map(e => e.split("-")[0].trim());
            let arrProgramasOpciones = this.selectProgramas.map(e => e.split("-")[0].trim());
            let arrProductosOpciones = this.selectProductos.map(e => e.split("-")[0].trim());
            let arrIndicadoresOpciones = this.selectIndicadores.map(e => e.split("-")[0].trim());
            let formData = new FormData();
            formData.append("pdt_id", this.pdtId);
            formData.append("vigencia", this.vigencia);
            formData.append("seccion_presupuestal", this.codigoSeccionPresupuestal);
            formData.append("dependencia", this.codigoDependencia);
            formData.append("sectores",JSON.stringify(arrSectoresOpciones));
            formData.append("programas",JSON.stringify(arrProgramasOpciones));
            formData.append("productos",JSON.stringify(arrProductosOpciones));
            formData.append("indicadores",JSON.stringify(arrIndicadoresOpciones));
            const response = await fetch(base_url+"/Presupuesto/Procesos/InversionInicial/getEstructuraPresupuestalPoai",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrEstructuraPresupuestal = objData.estructura_presupuestal;
            await this.armarRubro();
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

                if (this.checkIndicadorProducto == true && indicadorProducto) {
                    element.rubro += "." + indicadorProducto;
                }

                element.rubro += "-" + bpin;

                if (this.checkMeta == true && meta) {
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
            formData.append("meta", this.checkMeta ? (this.arrItem['codigo_meta'] || '') : '');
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
        },

        cleanFiltroInversion:function(tipo="sector"){
            if(tipo=="sector"){
                this.selectProgramas = [];
                this.selectProductos = [];
                this.selectIndicadores = [];
                this.$nextTick(() => {
                    this.limpiarTextoFiltro('programas');
                    this.limpiarTextoFiltro('productos');
                    this.limpiarTextoFiltro('indicadores');
                });
            }else if(tipo=="programas"){
                this.selectProductos = [];
                this.selectIndicadores = [];
                this.$nextTick(() => {
                    this.limpiarTextoFiltro('productos');
                    this.limpiarTextoFiltro('indicadores');
                });

            }else if(tipo=="productos"){
                this.selectIndicadores = [];
                this.$nextTick(() => {
                    this.limpiarTextoFiltro('indicadores');
                });
            }
        },

        limpiarTextoFiltro: function(nombre){
            const selector = this.$refs[nombre];
            if(selector){
                selector.showData = selector.placeholder;
                selector.valueData = [];
                selector.intCheckAll = false;
            }
        },

        exportPdf: function() {
            if (!this.vigencia) {
                Swal.fire("Atención", "Primero debe seleccionar la vigencia y generar el presupuesto para poder exportarlo.", "info");
                return false;
            }

            let urlExport = base_url + "/Presupuesto/Procesos/InversionInicial/pdf";
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlExport;

            function addField(name, value) {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = name;
                input.value = value;
                form.appendChild(input);
            }

            addField("vigencia", this.vigencia);
            addField("pdt_id", this.pdtId);
            addField("seccion_presupuestal", this.codigoSeccionPresupuestal);

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        exportData:function(){
            if (!this.vigencia) {
                Swal.fire("Atención", "Primero debe seleccionar la vigencia y generar el presupuesto para poder exportarlo.", "info");
                return false;
            }
            let urlExport =base_url+"/Presupuesto/Procesos/InversionInicial/excel";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("vigencia", this.vigencia);
            addField("pdt_id", this.pdtId);
            addField("seccion_presupuestal", this.codigoSeccionPresupuestal);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },      
    },

    computed:{
        filterProgramas:function(){
            const selected = this.selectSectores;
            const arrData = this.arrProgramas;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.sector){ filtro.push(det); }
                })
            });
            return filtro;
        },

        filterProductos:function(){
            const selected = this.selectProgramas;
            const arrData = this.arrProductos;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.programa){ filtro.push(det); }
                })
            });
            return filtro;
        },

        filterIndicadores:function(){
            const selected = this.selectProductos;
            const arrData = this.arrIndicadores;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.producto){ filtro.push(det); }
                })
            });
            return filtro;
        },

        
    }
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = viewFormatNumber;
App.mount("#myapp");