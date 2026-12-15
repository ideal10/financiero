import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber,openWindow,parseDecimal } from "../../utils/generales.js";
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
            isFuentes:false,
            isFinalizar:false,
            strFecha:new Date().toISOString().split("T")[0],
            strRubro:"",
            selectSector:"",
            selectPrograma:"",
            selectProducto:"",
            selectActo:"",
            selectActoPlaneacion:"",
            selectModificacion:"",
            selectTraslado:"R",
            selectTipoCuenta:"I",
            selectTipoGasto:"1",
            selectSeccion:"",
            selectDependencia:"",
            selectSeccion:"",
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
            intTipoModificacion:"",
            isActoPlaneacion:false,
            arrDetalle:[],
            arrVigencias:[],
            arrSecciones:[],
            arrDependencias:[],
            arrSecciones:[],
            arrAreas:[],
            arrActos:[],
            arrActosPlaneacion:[],
            arrSectores:[],
            arrProgramas:[],
            arrProductos:[],
            errores:{}
        }
    },

    async mounted() {
        const intPageVal = this.$refs.pageType.value;
        const modificacion = this.$refs.modificacion.value;
        const acto = this.$refs.acto.value;
        this.intTipoModificacion = this.$refs.tipoModificacion.value;

        if(intPageVal == 1){
            this.getData();
        }

        if(acto != ""){
            this.selectModificacion = modificacion;
            this.selectActo = acto;
            await this.getActos();
            await this.getDetalle();
        }

        if(this.intTipoModificacion != 1){
            this.selectTipoCuenta = "G";
            this.selectTipoGasto = 3;
        }
        
    },
    methods: {

        getActos:async function(flag=0){
            if(this.selectModificacion != ""){
                const formData = new FormData();
                formData.append("tipo_modificacion",this.intTipoModificacion);
                formData.append("tipo",this.selectModificacion);
                formData.append("acto",flag);
                this.isLoading = true;
                try{
                    const response = await fetch(base_url+"/Presupuesto/Procesos/Modificaciones/getActos",{"method":"POST",body:formData});
                    const objData = await response.json();
                    this.arrActos = objData.actos;
                    this.arrActosPlaneacion = objData.actos_planeacion
                }catch(error){
                    this.arrActos = [];
                    this.arrActosPlaneacion = [];
                    Swal.fire("Error","No se pudieron cargar los actos administrativos","error");
                }finally{
                    this.isLoading = false;
                }
            }
        },

        getDetalle:async function(type=0){
            if(this.selectActo != ""){
                const formData = new FormData();
                formData.append("acto",this.selectActo);
                formData.append("tipo",this.selectModificacion);
                formData.append("tipo_modificacion",this.intTipoModificacion);
                formData.append("acto_planeacion",this.selectActoPlaneacion);
                formData.append("actualizar",type);
                
                this.isLoading = true;
                try{
                    const response = await fetch(base_url+"/Presupuesto/Procesos/Modificaciones/getActoDetalle",{"method":"POST",body:formData});
                    const objData = await response.json();

                    this.arrDetalle = objData.detalle;

                    if(this.intTipoModificacion == 1){
                        this.arrActosPlaneacion = objData.actos_planeacion;

                        if(objData.plan_acuerdo_id != 0){
                            this.isActoPlaneacion = true;
                            this.selectActoPlaneacion = objData.plan_acuerdo_id;
                        }
                    }
                }catch(error){
                    this.arrDetalle = [];
                    Swal.fire("Error","No se pudo cargar el detalle del acto administrativo","error");
                }finally{
                    this.isLoading = false;
                }
            }
        },

        getData:async function(){
            const response = await fetch(base_url+"/Presupuesto/Procesos/Modificaciones/getDatosIniciales");
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrVigencias = objData.vigencias;
            this.arrAreas = objData.areas;
            this.arrSecciones = objData.bases;
            this.selectSeccion = this.arrSecciones[0].codigo;
            this.objParametros = {funcionamiento:objData.funcionamiento,inversion:objData.inversion};
        },

        getDependencias: async function(){
            const formData = new FormData();
            formData.append("seccion",this.selectSeccion);

            const response = await fetch(base_url+"/Presupuesto/Procesos/Modificaciones/getDependencias",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDependencias = objData;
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
            formData.append("rubro",this.strRubro);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",this.strBuscar);
            formData.append("tipo_modificacion",this.intTipoModificacion);
            formData.append("seccion",this.selectSeccion);
            formData.append("tipo_gasto",this.selectTipoGasto);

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
            if((tipoBusqueda == "rubro_gasto" || tipoBusqueda =="rubro_ingreso") && inputBusqueda != ""){
                this.objCuenta = this.arrData.length > 0 ? this.arrData[0] : {"nombre":"","codigo":""};
                this.selectDependencia = this.objCuenta.dependencia;
                this.selectMedioPago = this.objCuenta.medio_pago;
                this.selectVigenciaGasto = this.objCuenta.vigencia;
                this.objFuente = {codigo:this.objCuenta.fuente,nombre:this.objCuenta.nombre_fuente}
            }else if(tipoBusqueda =="proyecto_bpin" && inputBusqueda != ""){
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
                        "acto_plan_id":vue.selectActoPlaneacion,
                        "modificacion":vue.selectModificacion,
                        "nombre_acto":vue.selectActo != "" ? vue.arrActos.filter(function(e){return e.id == vue.selectActo})[0] : "",
                        "finalizar":vue.isFinalizar,
                        "fecha":vue.objActo.fecha,
                        "detalle":vue.arrDetalle,
                        "diferencia_fuente":vue.isFuentes,
                        "diferencia_detalle":vue.totales.diferencia != 0,
                        "tipo_modificacion":vue.intTipoModificacion,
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

        actualizar:async function(){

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

        getRubro:async function(){
            const arrTipoRubros = { 
                "2.1":{cuenta:"G",tipo:1,buscar:"rubro_gasto"}, 
                "2.2":{cuenta:"G",tipo:2,buscar:"rubro_gasto"}, 
                "1.1":{cuenta:"I",tipo:"",buscar:"rubro_ingreso"} 
            };
            if(this.strRubro != ""){
                let buscar="";
                const tipoRubro = this.strRubro.slice(0,3);
                if(arrTipoRubros[tipoRubro]){
                    this.selectTipoCuenta = arrTipoRubros[tipoRubro].cuenta;
                    this.selectTipoGasto = arrTipoRubros[tipoRubro].tipo;
                    buscar = arrTipoRubros[tipoRubro].buscar;
                }else{
                    this.selectTipoCuenta = "G";
                    this.selectTipoGasto = 3;
                    buscar = "proyecto_bpin";
                }
                await this.getSearch(1,buscar,buscar);
                this.strRubro = "";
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

            if(this.objFuente.codigo ==""){
                Swal.fire("Atención!","Debe seleccionar un rubro","warning");
                return false;
            }

            if(this.objValor.valor <= 0 || this.objValor.valor == ""){
                Swal.fire("Atención!","El valor no puede ser menor o igual a cero","warning");
                return false;
            }

            

            if(this.selectModificacion == 3 && this.selectSeccion == ""){
                Swal.fire("Atención!","Debe seleccionar la sección","warning");
                return false;
            }

            if(this.selectModificacion == 2 && this.saldo < parseFloat(this.objValor.valor) || 
            this.selectModificacion == 3 && this.saldo < parseFloat(this.objValor.valor) && this.selectTraslado == "R" ){
                Swal.fire("Atención!","El valor no puede ser mayor al saldo","warning");
                return false;
            }

            let seccion = this.selectSeccion;
            let objSeccion = this.arrSecciones.filter(function(e){return seccion == e.codigo;})[0];

            const obj = {
                "tipo_cuenta":this.selectModificacion != 3 ? this.selectTipoCuenta : this.selectTraslado,
                "tipo_gasto":this.selectTipoGasto,
                "seccion":objSeccion.codigo,
                "dependencia":this.selectDependencia,
                "vigencia":this.selectVigenciaGasto,
                "medio_pago":this.selectMedioPago,
                "cuenta":this.objCuenta,
                "fuente":this.objFuente,
                "bpin":this.objProyecto.codigo,
                "nombre_bpin":this.objProyecto.nombre,
                "indicador":this.objProyecto.indicador,
                "meta":this.objProyecto.meta,
                "nombre_indicador":this.objProyecto.nombre_indicador ? this.objProyecto.nombre_indicador : "",
                "nombre_meta":this.objProyecto.nombre_meta ? this.objProyecto.nombre_meta : "",
                "nombre_vigencia":this.objCuenta.nombre_vigencia ? this.objCuenta.nombre_vigencia : this.objProyecto.nombre_vigencia,
                "nombre_seccion":objSeccion.nombre,
                "nombre_dependencia":this.objCuenta.nombre_dependencia ? this.objCuenta.nombre_dependencia :this.objProyecto.nombre_seccion  ,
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
                e.indicador == obj.indicador && e.meta == obj.meta && e.seccion == obj.seccion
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

            this.selectDependencia="";
            this.selectSeccion=this.arrSecciones[0].codigo;
            this.objCuenta={nombre:"",codigo:""};
            this.objFuente={nombre:"",codigo:""};
            this.strRubro ="";
        },

        delItem:function(index){
            this.arrDetalle.splice(index,1);
        },

        view:function(){
            if(this.intTipoModificacion == 1){
                window.location.href=`${base_url}/presupuesto/procesos/modificacion-programacion-presupuestal/crear/${this.selectModificacion}/${this.selectActo}/${this.intTipoModificacion}`;
            }else{
                window.location.href=`${base_url}/planeacion/procesos/modificacion-proyecto/crear/${this.selectModificacion}/${this.selectActo}/${this.intTipoModificacion}`;
            }
        },

        exportData:function(type){
            if(type == 1){
                openWindow(`${base_url}/presupuesto/procesos/modificacion-programacion-presupuestal/pdf/${this.selectModificacion}/${this.selectActo}/${this.intTipoModificacion}`)
            }else{
                openWindow(`${base_url}/presupuesto/procesos/modificacion-programacion-presupuestal/excel/${this.selectModificacion}/${this.selectActo}/${this.intTipoModificacion}`)
            }
        },

        formatInputNumber:function(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
        },
    },
    computed:{
        filterDependencias:function(){
            let codigo = this.selectSeccion;
            let seccion = this.arrSecciones.filter(function(e){return e.codigo == codigo});

            return seccion.length > 0 ? seccion[0].dependencias : [];
        },

        objActo:function(){
            const id = this.selectActo;
            let data = this.arrActos.filter(function(e){return e.id == id;});
            if(data.length > 0){
                data = data[0];
            }else{
                data = {tipo:"",inicial:0,adicion:0,reduccion:0,traslado:0,fecha:"",fecha_formato:""};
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
            return {"gastos":parseDecimal(gastos),"ingresos":parseDecimal(ingresos),"diferencia":parseDecimal(diferencia)};
        },

        fuentes:function(){
            const fuentes = [];
            let totalDiferencia = 0;
            this.arrDetalle.forEach(function(e){
                let fuente = fuentes.filter(function(f){
                    return f.codigo ==e.fuente.codigo;
                });
                if(fuente.length > 0){
                    fuente = fuente[0];
                    let index = fuentes.findIndex(function(f){return f.codigo == e.fuente.codigo;});
                    let ingreso = parseFloat(e.ingreso.valor)+parseFloat(fuente.ingreso);
                    let gasto = parseFloat(e.gasto.valor)+parseFloat(fuente.gasto);

                    ingreso = parseDecimal(ingreso);
                    gasto = parseDecimal(gasto);

                    let diferencia = ingreso-gasto;
                    fuente["ingreso"] = ingreso;
                    fuente["gasto"] = gasto;
                    fuente["diferencia"] = diferencia;
                    fuentes[index] = fuente
                }else{
                    let diferencia = parseFloat(e.ingreso.valor)-parseFloat(e.gasto.valor);
                    fuentes.push({
                        codigo:e.fuente.codigo,
                        nombre:e.fuente.nombre,
                        ingreso:e.ingreso.valor,
                        gasto:e.gasto.valor,
                        diferencia:diferencia,
                    });
                }
            });
            fuentes.forEach(function(e){
                totalDiferencia+=parseFloat(e.diferencia);
            })
            this.isFuentes = totalDiferencia != 0;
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

        saldo:function(){
            let saldo = 0;
            if(this.objCuenta.saldo){
                saldo = this.objCuenta.saldo;
            }else if(this.objProyecto.saldo){
                saldo = this.objProyecto.saldo;
            }
            return saldo;
        },

    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.config.globalProperties.$parseDecimal = parseDecimal;
App.mount("#myapp");
