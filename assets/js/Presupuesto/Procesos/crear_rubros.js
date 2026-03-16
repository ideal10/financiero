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
            objCuenta:{nombre:"",codigo:""},
            objFuente:{nombre:"",codigo:""},
            objProgramatico:{nombre:"",codigo:""},
            objClasificador:{nombre:"",codigo:""},
            objParametros:{funcionamiento:"",inversion:""},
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

        getData:async function(){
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

            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Procesos/CrearRubros/getBuscar",{method:"POST",body:formData,signal});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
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
                        "id":vue.intConsecutivo,
                        "acto_id":vue.objActo.id,
                        "modificacion":vue.selectModificacion,
                        "finalizar":vue.isFinalizar,
                        "fecha":vue.strFecha,
                        "detalle":vue.arrDetalle,
                        "diferencia_fuente":vue.isFuentes,
                        "diferencia_detalle":vue.totales.diferencia != 0,
                    }

                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Presupuesto/Procesos/Modificaciones/guardar",{method:"POST",body:JSON.stringify(data)});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                        vue.errores = objData.errores ? objData.errores : {};
                        vue.arrDetalle = objData.detalle ? objData.detalle : [];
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
            }
        },

        addItem:function(){
            if(this.selectActo == ""){
                Swal.fire("Atención!","Debe seleccionar el acto administrativo","warning");
                return false;
            }

            if(this.selectModificacion == ""){
                Swal.fire("Atención!","Debe seleccionar el tipo de modificación","warning");
                return false;
            }

            if(this.objFuente.codigo ==""){
                Swal.fire("Atención!","Debe seleccionar un rubro","warning");
                return false;
            }

            if(this.objValor.valor <= 0 || this.objValor.valor == ""){
                Swal.fire("Atención!","El valor no puede ser menor o igual a cero","warning");
                return false;
            }

            if(this.selectModificacion == 2 && this.saldo < parseFloat(this.objValor.valor) || 
            this.selectModificacion == 3 && this.saldo < parseFloat(this.objValor.valor) && this.selectTraslado == "R" ){
                Swal.fire("Atención!","El valor no puede ser mayor al saldo","warning");
                return false;
            }

            const obj = {
                "tipo_cuenta":this.selectModificacion != 3 ? this.selectTipoCuenta : this.selectTraslado,
                "tipo_gasto":this.selectTipoGasto,
                "dependencia":this.selectDependencia,
                "vigencia":this.selectVigenciaGasto,
                "medio_pago":this.selectMedioPago,
                "cuenta":this.objCuenta,
                "fuente":this.objFuente,
                "bpin":this.objProyecto.codigo,
                "nombre_bpin":this.objProyecto.nombre,
                "indicador":this.objProyecto.indicador,
                "nombre_indicador":this.objProyecto.nombre_indicador ? this.objProyecto.nombre_indicador : "",
                "meta":this.objProyecto.meta,
                "nombre_meta":this.objProyecto.nombre_meta ? this.objProyecto.nombre_meta : "",
                "nombre_vigencia":this.objCuenta.nombre_vigencia ? this.objCuenta.nombre_vigencia : this.objProyecto.nombre_vigencia,
                "nombre_dependencia":this.objCuenta.nombre_dependencia ? this.objCuenta.nombre_dependencia : this.objProyecto.nombre_seccion,
                "saldo":this.saldo, 
            }

            if(this.selectModificacion == 3){
                obj['ingreso'] = this.selectTraslado == "C" ? this.objValor: {valor:0,valor_formato:"$0"}
                obj['gasto'] = this.selectTraslado == "R" ? this.objValor: {valor:0,valor_formato:"$0"}
            }else{
                obj['ingreso'] = this.selectTipoCuenta == "I" ? this.objValor: {valor:0,valor_formato:"$0"}
                obj['gasto'] = this.selectTipoCuenta == "G" ? this.objValor: {valor:0,valor_formato:"$0"}
            }

            let flag = this.arrDetalle.filter(function(e){
                return  e.dependencia == obj.dependencia &&  e.vigencia == obj.vigencia &&
                e.medio_pago == obj.medio_pago && e.cuenta == obj.cuenta &&
                e.fuente == obj.fuente && e.bpin == obj.bpin &&
                e.indicador == obj.indicador && e.meta == obj.meta
            }).length > 0;

            if(flag){
                Swal.fire("Atención!","Este detalle ya fue agregado, intente con otro.","warning");
                return false;
            }

            this.arrDetalle.push(JSON.parse(JSON.stringify(obj)));

            this.objProyecto={
                nombre:"",
                codigo:"",
                sector:"",
                programa:"",
                producto:"",
                indicador:"",
                meta:"",
                rubro:"",
            }
            this.objCuenta={nombre:"",codigo:""};
            this.objFuente={nombre:"",codigo:""};
            this.strRubro ="";
        },

        delItem:function(index){
            this.arrDetalle.splice(index,1);
        },
    },
    computed:{
        

    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
