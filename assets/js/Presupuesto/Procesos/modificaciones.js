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
            isModalClasificador:false,
            isModalFuente:false,
            isModalRubroIngreso:false,
            isModalRubroGasto:false,
            isModalRubro:false,

            //Variables
            isClasificador:false,
            isFinalizar:false,
            strFecha:new Date().toISOString().split("T")[0],
            strRubro:"",
            selectSector:"",
            selectPrograma:"",
            selectProducto:"",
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
            objValor:{valor:0,valor_formato:"$0"},
            arrDetalle:[],
            arrVigencias:[],
            arrSecciones:[],
            arrDependencias:[],
            arrAreas:[],
            arrActos:[],
            arrSectores:[],
            arrProgramas:[],
            arrProductos:[]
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
            this.arrData = [];
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("buscar_bpin",this.objProyecto.codigo);
            formData.append("buscar_sector",this.selectSector);
            formData.append("buscar_programa",this.selectPrograma);
            formData.append("buscar_producto",this.selectProducto);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",strBuscar);
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Procesos/Modificaciones/getBuscar",{method:"POST",body:formData});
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
            if((tipoBusqueda == "cuentas_ingresos_ccpet" || tipoBusqueda =="cuentas_gastos_ccpet") && inputBusqueda != ""){
                this.objCuenta = this.arrData.length > 0 ? this.arrData[0] : {"nombre":"","codigo":""};
            }else if(tipoBusqueda == "fuentes" && inputBusqueda != ""){
                this.objFuente = this.arrData.length > 0 ? this.arrData[0] :  {"nombre":"","codigo":""};
            }
            this.getBotones();
        },

        selectItem:function({...item},type=""){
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
            }else if(type=="clasificador"){
                this.objClasificador = item;
                this.isModalClasificador = false;
            }else if(type =="fuente"){
                this.objFuente = item;
                this.isModalFuente = false;
            }else if(type =="proyecto_bpin"){
                this.objProyecto = item;
                this.selectDependencia = this.objProyecto.seccion;
                this.selectMedioPago = this.objProyecto.pago;
                this.selectVigenciaGasto = this.objProyecto.vigencia;
                this.objFuente = {codigo:this.objProyecto.fuente,nombre:this.objProyecto.nombre_fuente}
                this.isModalRubro = false;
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
                    }
                }else{
                    this.objCuenta.codigo = arrRubro[0];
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

                    if(this.selectTipoCuenta=="I"){
                        this.getSearch(1,'cuentas_ingresos_ccpet',this.objCuenta.codigo);
                    }else{
                        this.getSearch(1,'cuentas_gastos_ccpet',this.objCuenta.codigo);
                    }
                }
                this.getSearch(1,'fuentes',this.objFuente.codigo);
            }
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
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

            if(this.selectVigenciaGasto=="" || this.selectVigenciaGasto==undefined){
                Swal.fire("Atención!","Debe seleccionar la vigencia de gasto","warning");
                return false;
            }

            if(this.selectDependencia=="" || this.selectDependencia==undefined){
                Swal.fire("Atención!","Debe seleccionar la dependencia","warning");
                return false;
            }

            if(this.selectMedioPago == "" || this.selectMedioPago==undefined){
                Swal.fire("Atención!","Debe seleccionar el medio de pago","warning");
                return false;
            }

            const obj = {
                "tipo_cuenta":this.selectTipoCuenta,
                "tipo_gasto":this.selectTipoGasto,
                "dependencia":this.selectDependencia,
                "vigencia":this.selectVigenciaGasto,
                "medio_pago":this.selectMedioPago,
                "ingreso":this.selectTipoCuenta == "I" ? this.objValor: {valor:0,valor_formato:"$0"},
                "gasto":this.selectTipoCuenta != "I" ? this.objValor: {valor:0,valor_formato:"$0"},
                "cuenta":this.objCuenta,
                "fuente":this.objFuente,
                "bpin":this.objProyecto.codigo,
                "nombre_bpin":this.objProyecto.nombre,
                "indicador":this.objProyecto.indicador,
                "nombre_indicador":this.objProyecto.nombre_indicador ? this.objProyecto.nombre_indicador : "",
                "meta":this.objProyecto.meta,
                "nombre_meta":this.objProyecto.nombre_meta ? this.objProyecto.nombre_meta : "",
                "nombre_vigencia":this.objCuenta.nombre_vigencia ? this.objCuenta.nombre_vigencia : this.objProyecto.nombre_vigencia,
                "nombre_dependencia":this.objCuenta.nombre_dependencia ? this.objCuenta.nombre_dependencia : this.objProyecto.nombre_seccion 
            }

            let flag = this.arrDetalle.filter(function(e){
                return e.tipo_cuenta == obj.tipo_cuenta && e.tipo_gasto == obj.tipo_gasto &&
                e.dependencia == obj.dependencia &&  e.vigencia == obj.vigencia &&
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

        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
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

        totales:function(){
            let gastos = 0;
            let ingresos = 0;
            this.arrDetalle.forEach(e => {
                gastos+=parseFloat(e.gasto.valor);
                ingresos+=parseFloat(e.ingreso.valor);
            });
            let diferencia = ingresos-gastos;
            return {"gastos":gastos,"ingresos":ingresos,"diferencia":diferencia};
        },

        fuentes:function(){
            const fuentes = [];
            this.arrDetalle.forEach(function(e){
                let fuente = fuentes.filter(function(f){
                    return f.codigo ==e.fuente.codigo;
                });
                if(fuente.length > 0){
                    fuente = fuente[0];
                    let index = fuentes.findIndex(function(f){return f.codigo == e.fuente.codigo;});
                    let ingreso = parseFloat(e.ingreso.valor)+parseFloat(fuente.ingreso);
                    let gasto = parseFloat(e.gasto.valor)+parseFloat(fuente.gasto);
                    let diferencia = ingreso-gasto;
                    fuente["ingreso"] = ingreso;
                    fuente["gasto"] = gasto;
                    fuente["diferencia"] = diferencia;
                    fuentes[index] = fuente
                }else{
                    fuentes.push({
                        codigo:e.fuente.codigo,
                        nombre:e.fuente.nombre,
                        ingreso:e.ingreso.valor,
                        gasto:e.gasto.valor,
                        diferencia:parseFloat(e.ingreso.valor)-parseFloat(e.gasto.valor),
                    });
                }
            });
            return fuentes;
        },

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
