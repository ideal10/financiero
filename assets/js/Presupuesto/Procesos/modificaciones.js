import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber } from "../../utils/generales.js";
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
            selectModificacion:"",
            selectTraslado:"",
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
            objProgramatico:{nombre:"",codigo:""},
            objClasificador:{nombre:"",codigo:""},
            objParametros:{funcionamiento:"",inversion:""},
            arrVigencias:[],
            arrSecciones:[],
            arrDependencias:[],
            arrAreas:[],
            arrActos:[],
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
            const response = await fetch(base_url+"/Presupuesto/Procesos/Modificaciones/getDatosIniciales");
            const objData = await response.json();
            this.arrActos = objData.actos;
            this.arrDependencias = objData.dependencias;
            this.arrVigencias = objData.vigencias;
            this.arrAreas = objData.areas;
            this.objParametros = {funcionamiento:objData.funcionamiento,inversion:objData.inversion};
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

        getRubro:function(){
            const arrTipoRubros = { "2.1":{cuenta:"G",tipo:1}, "2.2":{cuenta:"G",tipo:2}, "1.1":{cuenta:"I",tipo:""} };
            if(this.strRubro != ""){
                const tipoRubro = this.strRubro.slice(0,3);
                if(arrTipoRubros[tipoRubro]){
                    this.selectTipoCuenta = arrTipoRubros[tipoRubro].cuenta;
                    this.selectTipoGasto = arrTipoRubros[tipoRubro].tipo;
                }else{
                    this.selectTipoCuenta = "G";
                    this.selectTipoGasto = 3;
                }

                const arrRubro = this.strRubro.split("-");
                const funcionamiento = this.objParametros.funcionamiento;
                const inversion = this.objParametros.inversion;
                if(this.selectTipoGasto == 3){
                    if(inversion.indicador == 1){
                        let indicador = arrRubro[0].split(".");
                        this.objProyecto.sector = indicador[0];
                        this.objProyecto.programa = indicador[0]+indicador[1];
                        this.objProyecto.producto = indicador[0]+indicador[1]+indicador[3];
                        this.objProyecto.indicador = arrRubro[0];

                        if(inversion.subprograma == 1 && inversion.meta == 1){
                            indicador = arrRubro[0].split(".");
                            indicador = indicador[0]+indicador[1]+indicador[3]+indicador[4];
                            this.objProyecto.indicador = indicador;
                            this.objProyecto.codigo = arrRubro[1];
                            this.objFuente.codigo = arrRubro[2];
                            this.selectDependencia = arrRubro[3];
                            this.selectVigenciaGasto = arrRubro[4];
                            this.selectMedioPago = arrRubro[5];
                        }else if(inversion.subprograma == 1){

                            this.objFuente.codigo = arrRubro[2];
                            this.selectDependencia = arrRubro[3];
                            this.selectVigenciaGasto = arrRubro[4];
                            this.selectMedioPago = arrRubro[5];
                        }
                    }else{
                        this.objCuenta.codig = arrRubro[0];
                        this.objFuente.codigo = arrRubro[1];
                        if(funcionamiento.dependencia == 1){
                            this.selectDependencia = arrRubro[2];
                        }

                        if(funcionamiento.vigencia == 1){
                            this.selectVigenciaGasto = arrRubro[3];
                        }

                        if(funcionamiento.medio_pago == 1){
                            this.selectMedioPago = arrRubro[4];
                        }

                    }
                }
            }
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
    },
    computed:{
        objActo:function(){
            const id = this.selectActo;
            let data = this.arrActos.filter(function(e){return e.id == id;});
            if(data.length > 0){
                data = data[0];
            }else{
                data = {tipo:"",inicial:0,adicion:0,reduccion:0,traslado:0};
            }
            return data;
        },
    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
