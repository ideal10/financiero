import Button from "../../../Components/button.js";
import { formatNumber,cleanFormatNumber,openWindow } from "../../../utils/generales.js";
const app = {
    components:{
        "app-button":Button
    },

    data() {
        return {
            //Comun
            isLoading: false,
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            strBuscar:"",
            arrData:[],
            arrBotones:[],

            //Modales
            isModalRubroIngreso:false,
            isModalRubroGasto:false,
            isModalRubro:false,

            //Variables
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            strTipo:"",
            strRubro:"",
            selectSector:"",
            selectPrograma:"",
            selectProducto:"",
            selectTipoCuenta:"I",
            selectTipoGasto:"1",
            selectSeccion:"",
            selectDependencia:"",
            selectMedioPago:"",
            selectVigenciaGasto:"",
            selectArea:"",
            objCuenta:{nombre:"",codigo:""},
            objFuente:{nombre:"",codigo:""},
            objProyecto:{
                nombre:"",
                codigo:"",
                sector:"",
                programa:"",
                producto:"",
                indicador:"",
                meta:"",
                rubro:"",
                fuente:{nombre:"",codigo:""},
            },
            
            arrVigencias:[],
            arrSecciones:[],
            arrDependencias:[],
            arrAreas:[],
            arrActos:[],
            arrSectores:[],
            arrProgramas:[],
            arrProductos:[],
            errores:{}
        }
    },

    async mounted() {
        this.selectTipoCuenta = this.$refs.pageType.value;
        await this.getData();

        const rubro = this.$refs.rubro.value;
        const rubroTipo = this.$refs.rubroTipo.value;
        const fechaInicial = this.$refs.fechaInicial.value;
        const fechaFinal = this.$refs.fechaFinal.value;
        if(rubro != ""){
            this.strRubro = rubro;
            this.strFechaInicial = fechaInicial;
            this.strFechaFinal = fechaFinal;
            if(rubroTipo=="rubro_gasto"){
                this.selectTipoGasto = 1
            }else if(rubroTipo=="proyecto_bpin"){
                this.selectTipoGasto = 3
            }

            await this.getSearch(1,rubroTipo)
            await this.generar();
        }
    },
    methods: {
        generar:async function(){
            const obj = {
                fecha_inicial:this.strFechaInicial,
                fecha_final:this.strFechaFinal,
                tipo:this.strTipo,
                tipo_cuenta:this.selectTipoCuenta,
                cuenta:this.objCuenta.codigo,
                proyecto:this.objProyecto,
                fuente:this.objFuente.codigo,
                dependencia: this.selectDependencia,
                medio_pago: this.selectMedioPago,
                vigencia_gasto: this.selectVigenciaGasto,
            }

            const formData = new FormData();
            formData.append("data",JSON.stringify(obj));
            
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Reportes/Detalle/Auxiliar/generar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            
            this.$refs.tableData.innerHTML = objData;
        },

        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            this.intPagina = intPagina;
            this.arrData = [];
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("buscar_bpin",this.objProyecto.codigo);
            formData.append("buscar_sector",this.selectSector);
            formData.append("buscar_programa",this.selectPrograma);
            formData.append("buscar_producto",this.selectProducto);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",this.strBuscar);
            formData.append("rubro",this.strRubro);
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Reportes/Detalle/Auxiliar/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.arrSectores = objData.sectores ? objData.sectores : [];
            this.arrProgramas = objData.programas ? objData.programas : [];
            this.arrProductos = objData.productos ? objData.productos : [];
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.arrEstados = objData.estados;

            if((tipoBusqueda == "rubro_gasto" || tipoBusqueda =="rubro_ingreso")){
                this.objCuenta = this.arrData.length > 0 ? this.arrData[0] : {"nombre":"","codigo":""};
                this.selectDependencia = this.objCuenta.dependencia;
                this.selectMedioPago = this.objCuenta.medio_pago;
                this.selectVigenciaGasto = this.objCuenta.vigencia;
                this.objFuente = {codigo:this.objCuenta.fuente,nombre:this.objCuenta.nombre_fuente}
            }else if(tipoBusqueda =="proyecto_bpin"){
                this.objProyecto = this.arrData.length > 0 ? this.arrData[0] :{
                    nombre:"",
                    codigo:"",
                    sector:"",
                    programa:"",
                    producto:"",
                    indicador:"",
                    meta:"",
                    rubro:"",
                    fuente:{nombre:"",codigo:""},
                };
                this.selectDependencia = this.objProyecto.seccion;
                this.selectMedioPago = this.objProyecto.pago;
                this.selectVigenciaGasto = this.objProyecto.vigencia;
                this.objFuente = {codigo:this.objProyecto.fuente,nombre:this.objProyecto.nombre_fuente}
            }
            this.getBotones();
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        getData:async function(){
            const response = await fetch(base_url+"/Presupuesto/Reportes/Detalle/Auxiliar/getDatosIniciales");
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrVigencias = objData.vigencias;
            this.arrAreas = objData.areas;
        },

        selectItem:function({...item},type=""){
            this.strTipo = type;
            if(type =="rubro_ingreso"){
                this.objCuenta = item;
                this.selectDependencia = this.objCuenta.dependencia;
                this.selectMedioPago = this.objCuenta.medio_pago;
                this.selectVigenciaGasto = this.objCuenta.vigencia;
                this.objFuente = {codigo:this.objCuenta.fuente,nombre:this.objCuenta.nombre_fuente}
                this.isModalRubroIngreso = false;
            }else if(type=="rubro_gasto"){
                this.objCuenta = item;
                this.selectDependencia = this.objCuenta.dependencia;
                this.selectMedioPago = this.objCuenta.medio_pago;
                this.selectVigenciaGasto = this.objCuenta.vigencia;
                this.objFuente = {codigo:this.objCuenta.fuente,nombre:this.objCuenta.nombre_fuente}
                this.isModalRubroGasto = false;
            }else if(type =="proyecto_bpin"){
                this.objProyecto = item;
                this.selectDependencia = this.objProyecto.seccion;
                this.selectMedioPago = this.objProyecto.pago;
                this.selectVigenciaGasto = this.objProyecto.vigencia;
                this.objFuente = {codigo:this.objProyecto.fuente,nombre:this.objProyecto.nombre_fuente}
                this.isModalRubro = false;
            }
        },

        exportData:function(){
            const obj = {
                fecha_inicial:this.strFechaInicial,
                fecha_final:this.strFechaFinal,
                tipo:this.strTipo,
                tipo_cuenta:this.selectTipoCuenta,
                cuenta:this.objCuenta.codigo,
                proyecto:this.objProyecto,
                fuente:this.objFuente.codigo,
                dependencia: this.selectDependencia,
                medio_pago: this.selectMedioPago,
                vigencia_gasto: this.selectVigenciaGasto,
            }

            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action = base_url+"/presupuesto/reportes/auxiliar/excel";
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            addField("data",JSON.stringify(obj));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        formatInputNumber:function(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
        },
    },
    computed:{

        filterSectores:function(){
            return this.arrSectores;
        },

        filterProgramas:function(){
            const sector = this.selectSector;
            let programas = this.arrProgramas.filter(function(e){return e.sector == sector});
            return programas.length > 0 ? programas : [];
        },

        filterProductos:function(){
            const programa = this.selectPrograma;
            let productos = this.arrProductos.filter(function(e){return e.programa == programa});
            return productos.length > 0 ? productos : [];
        },
    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
