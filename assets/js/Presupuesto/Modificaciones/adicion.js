import Button from "../../Components/button.js";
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
            isModalCuentasIngresosCcpet:false,
            isModalCuentasGastosCcpet:false,
            isModalClasificador:false,
            isModalFuente:false,

            //Variables
            isClasificador:false,
            isFinalizar:false,
            strFecha:new Date().toISOString().split("T")[0],
            strRubro:"",
            selectActo:"",
            selectTipoCuenta:"I",
            selectTipoGasto:"1",
            selectSeccion:"",
            selectDependencia:"",
            selectMedioPago:"",
            selectVigenciaGasto:"",
            selectArea:"",
            intValorActo:0,
            objCuenta:{nombre:"",codigo:""},
            objFuente:{nombre:"",codigo:""},
            objProyecto:{nombre:"",codigo:""},
            objProgramatico:{nombre:"",codigo:""},
            objClasificador:{nombre:"",codigo:""},
            arrVigencias:[],
            arrSecciones:[],
            arrDependencias:[],
            arrAreas:[],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 1){
            this.getData();
        }else if(intPageVal == 2){
            this.getEdit();
        }else{
            this.getSearch(1,"buscar");
        }
    },
    methods: {
        getData:async function(){
            const response = await fetch(base_url+"/Presupuesto/Modificaciones/Adicion/getData");
            const objData = await response.json();
            this.arrAreas = objData.areas;
            this.arrVigencias = objData.vigencias;
            this.arrSecciones = objData.secciones;
            this.arrDependencias = objData.dependencias;
        },
        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",strBuscar);
            formData.append("action","search");
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Modificaciones/Adicion/getSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.arrExportData = objData.full_data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.arrEstados = objData.estados;
            if(tipoBusqueda == "cuentas_ingresos_ccpet" && inputBusqueda != ""){
                this.objCuenta = this.arrData.length > 0 ? this.arrData[0] : {"nombre":"","codigo":""};
            }else if(tipoBusqueda == "fuentes" && inputBusqueda != ""){
                this.objFuente = this.arrData.length > 0 ? this.arrData[0] :  {"nombre":"","codigo":""};
            }
            this.getBotones();
        },
        selectItem:function({...item},type=""){
            if(type =="cuentas_ingresos_ccpet"){
                this.objCuenta = item;
                this.isModalCuentasIngresosCcpet = false;
                /* const arrClasificador = this.arrClasificadores.filter(function(e){return e.cuenta == app.objCuenta.codigo});
                this.selectClasificadores(arrClasificador); */
            }else if(type=="cuentas_gastos_ccpet"){
                this.objCuenta = item;
                this.isModalCuentasGastosCcpet = false;
            }else if(type=="clasificador"){
                this.objClasificador = item;
                this.isModalClasificador = false;
            }else if(type =="fuente"){
                this.objFuente = item;
                this.isModalFuente = false;
            }
        },
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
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
        filterDependencias:function(){
            let seccion = this.selectSeccion;
            return this.arrDependencias.filter(e=>e.unidad == seccion)
        }
    }
}
Vue.createApp(app).mount("#myapp");
