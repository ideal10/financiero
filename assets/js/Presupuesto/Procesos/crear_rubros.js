import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber,openWindow } from "../../utils/generales.js";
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
            isModalFuente:false,
            isModalCuentasGastosCcpet:false,
            isModalCuentasIngresosCcpet:false,
            isModalBancoProyectos:false,
            isModalIndicadores:false,
            isModalMetas:false,
            isModalFuentes:false,

            //Variables
            isClasificador:false,
            strFecha:new Date().toISOString().split("T")[0],
            strRubro:"",
            selectSector:"",
            selectPrograma:"",
            selectProducto:"",
            selectActo:"",
            selectModificacion:"",
            selectTraslado:"R",
            selectTipoCuenta:"I",
            selectTipoGasto:"1",
            selectSeccion:"",
            selectDependencia:"",
            selectMedioPago:"",
            selectVigenciaGasto:"",
            selectArea:"",
            intValorActo:0,
            strSector:"",
            strPrograma:"",

            objCuenta:{nombre:"",codigo:""},
            objFuente:{nombre:"",codigo:""},
            objProgramatico:{nombre:"",codigo:""},
            objClasificador:{nombre:"",codigo:""},
            objParametros:{funcionamiento:"",inversion:""},
            objProyecto:{},
            objIndicador:{},
            objMeta:{nombre:"",codigo:""},
            objValor:{valor:0,valor_formato:"$0"},
            
            arrDetalle:[],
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
        this.getData();
    },

    methods: {

        getRubros:async function(){
            const formData = new FormData();
            formData.append("tipo",this.selectTipoCuenta);

            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Procesos/CrearRubros/getRubros",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            this.arrDetalle = objData;
        },

        getData:async function(){
            await this.getRubros();
            const response = await fetch(base_url+"/Presupuesto/Procesos/CrearRubros/getDatosIniciales");
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrVigencias = objData.vigencias;
            this.arrAreas = objData.areas;
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            if (this.currentController) {
                this.currentController.abort();
            }
            this.currentController = new AbortController();
            const { signal } = this.currentController;

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo",tipoBusqueda);
            formData.append("sector",this.strSector);
            formData.append("programa",this.strPrograma);
            formData.append("bpin",this.objProyecto.id);
            formData.append("indicador",this.objIndicador.codigo);

            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Procesos/CrearRubros/getBuscar",{method:"POST",body:formData,signal});
            const objData = await response.json();
            this.isLoading = false;

            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.arrProgramas = objData.programas;
            this.arrSectores = objData.sectores;
            this.getBotones();
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        save:async function(){
            const vue =this;
            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const data = {
                        "tipo":vue.selectTipoCuenta,
                        "rubros":vue.rubros,
                    }

                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Presupuesto/Procesos/CrearRubros/guardar",{method:"POST",body:JSON.stringify(data)});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        vue.getRubros();
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        selectItem:function(data,type=""){
            if(type =="fuente"){
                this.objFuente = data;
                this.isModalFuente = false;
            }else if(type =="cuentas_gastos_ccpet"){
                this.objCuenta = data;
                this.isModalCuentasGastosCcpet = false;
            }else if(type =="cuentas_ingresos_ccpet"){
                this.objCuenta = data;
                this.isModalCuentasIngresosCcpet = false;
            }else if(type=="banco_proyectos"){
                this.objProyecto = data;
                console.log(data);
                this.isModalBancoProyectos = false;
            }else if(type=="indicadores"){
                this.objIndicador = data;
                this.isModalIndicadores = false;
            }else if(type=="metas"){
                this.objMeta = data;
                this.isModalMetas = false;
            }
        },

        addItem:function(){
            if(this.selectTipoCuenta == ""){
                Swal.fire("Atención!","Debe seleccionar el tipo de cuenta","warning");
                return false;
            }

            if(this.selectTipoCuenta == "IN"){
                if(this.objProyecto.id ==""){
                    Swal.fire("Atención!","Debe seleccionar el bpin","warning");
                    return false;
                }

                if(this.objIndicador.codigo ==""){
                    Swal.fire("Atención!","Debe seleccionar el indicador","warning");
                    return false;
                }

            }else{
                if(this.objCuenta.codigo ==""){
                    Swal.fire("Atención!","Debe seleccionar la cuenta","warning");
                    return false;
                }
            }


            if(this.objFuente.codigo ==""){
                Swal.fire("Atención!","Debe seleccionar la fuente","warning");
                return false;
            }

            

            if(this.selectDependencia ==""){
                Swal.fire("Atención!","Debe seleccionar la dependencia","warning");
                return false;
            }

            if(this.selectVigenciaGasto ==""){
                Swal.fire("Atención!","Debe seleccionar la vigencia","warning");
                return false;
            }

            if(this.selectMedioPago ==""){
                Swal.fire("Atención!","Debe seleccionar el medio de pago","warning");
                return false;
            }

            const dependencia = this.selectDependencia;
            const vigencia = this.selectVigenciaGasto;

            const obj = {
                "existe":0,
                "tipo_cuenta":this.selectTipoCuenta,
                "dependencia":this.selectDependencia,
                "vigencia":this.selectVigenciaGasto,
                "medio_pago":this.selectMedioPago,
                "nombre":this.selectTipoCuenta == "IN" ? this.objProyecto.objeto : this.objCuenta.nombre,
                "codigo":this.selectTipoCuenta == "IN" ? this.objProyecto.bpin : this.objCuenta.codigo,
                "indicador":this.objIndicador.codigo,
                "meta":this.objMeta.codigo,
                "codigo_fuente":this.objFuente.codigo,
                "nombre_fuente":this.objFuente.nombre,
                "nombre_vigencia":this.arrVigencias.filter(function(e){return e.codigo == vigencia})[0]['nombre'],
                "nombre_dependencia":this.arrDependencias.filter(function(e){return e.codigo == dependencia})[0]['nombre'],
                "nombre_indicador":this.objIndicador.nombre,
                "nombre_meta":this.objMeta.nombre,
            }

            const tipoCuenta = this.selectTipoCuenta;

            let flag = this.arrDetalle.filter(function(e){
                if(tipoCuenta == "IN"){
                    return  e.dependencia == obj.dependencia 
                    &&  e.vigencia == obj.vigencia 
                    && e.medio_pago == obj.medio_pago 
                    && e.codigo == obj.codigo 
                    && e.codigo_fuente == obj.codigo_fuente
                    && e.meta == obj.meta
                    && e.indicador == obj.indicador
                }else{
                    return  e.dependencia == obj.dependencia 
                    &&  e.vigencia == obj.vigencia 
                    && e.medio_pago == obj.medio_pago 
                    && e.codigo == obj.codigo 
                    && e.codigo_fuente == obj.codigo_fuente
                }
            }).length > 0;

            if(flag){
                Swal.fire("Atención!","Este rubro ya fue agregado, intente con otro.","warning");
                return false;
            }

            this.arrDetalle.unshift(JSON.parse(JSON.stringify(obj)));
            this.objCuenta={};
            this.objFuente={};
            this.objProyecto={};
            this.objIndicador={};
            this.objMeta={codigo:"",nombre:""};
            this.selectVigenciaGasto ="";
            this.selectMedioPago ="";
            this.selectDependencia ="";
        },

        delItem:function(index){
            this.arrDetalle.splice(index,1);
        },
    },
    computed:{
        rubros:function(){
            return this.arrDetalle.filter(function(e){return e.existe == 0});
        }
    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
