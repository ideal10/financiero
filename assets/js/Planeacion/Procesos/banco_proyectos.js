import Button from "../../Components/button.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../Components/multiselect/multiselect.js";
const app = {
    components:{
        "app-button":Button,
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
    },
    data() {
        return {
            vue:"",
            //Otros
            isLoading:false,

            //Modales
            isModalFuente:false,

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrBotones:[],
            arrData:[],

            //Filtros
            strBuscar:"",
            strCodigo:"",
            strSector:"",
            strPrograma:"",
            strSubprograma:"",

            //Variables
            strNombre:"",
            strEntidad:"",
            strBpin:"",
            strObjeto:"",
            strFechaRegistro:new Date().toISOString().split("T")[0],
            strEstadoProyecto:"",
            intConsecutivo:"",
            intEstado:"S",
            intPlan:"",
            intLinea:"",
            intDependencia:"",
            intSeccion:"",
            errores:[],
            arrConsecutivos:[],
            arrPlanes:[],
            arrIndicadores:[],
            arrSecciones:[],
            arrDependencias:[],
            objPlan:{},
            intIndex:"",
            
        };
    },
    mounted(){
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getData();
        }
    },
    methods: {

        save:async function(){
            const vueObj = this;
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
                    if(!vueObj.validCuatrenioCantidad()){
                        return false;
                    }

                    let obj = {
                        "consecutivo":vueObj.intConsecutivo,
                        "plan":vueObj.intPlanDesarrollo,
                        "lineas":vueObj.selectLineas,
                        "estado":vueObj.intEstado,
                        "indicadores":vueObj.arrIndicadores,
                    }
                    const formData = new FormData();
                    formData.append("data",JSON.stringify(obj));

                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/planeacion/procesos/plan-indicativo/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        if(objData.errores){
                            vueObj.errores = objData.errores;
                        }else{
                            vueObj.errores =[];
                        }
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        getData:async function(){
            const response = await fetch(base_url+"/Planeacion/Procesos/BancoProyectos/getDatosIniciales");
            const objData = await response.json();
            this.arrPlanes = objData.planes;
            this.arrSecciones = objData.secciones;
        },

        changeSeccion:async function(){
            this.arrDependencias = [];
            if(this.intSeccion != ""){
                const formData = new FormData();
                formData.append("seccion",this.intSeccion);
                formData.append("vigencia",this.strFechaRegistro.split("-")[0]);
                const response = await fetch(base_url+"/Planeacion/Procesos/BancoProyectos/getDependencias",{method:"POST",body:formData});
                const objData = await response.json();
                this.arrDependencias = objData;
            }
        },

        changePlan:function(){
            const vue = this; 
            this.objPlan={};
            if(this.intPlan != ""){
                this.objPlan = this.arrPlanes.filter(function(e){return vue.intPlan == e.id;})[0];
                this.arrIndicadores = this.objPlan.indicadores;
                this.changeValor();
            }
        },

        changeValor:function(){
            for (let i = 0; i < this.arrIndicadores.length; i++) {
                const e = this.arrIndicadores[i];
                let valor = this.setValue(e.fuente.valor_formato);
                e.fuente.valor = valor;
                e.fuente.valor_formato = this.formatMoney(valor);
                e.bpin = this.strBpin;

                let rubro = this.formatCodigo(this.objPlan.subprograma,[2,2,3,3]);
                rubro+='-'+e.codigo+'-'+e.bpin+"-"+e.fuente.codigo;
                e.rubro = rubro;

                this.arrIndicadores[i] = e;
            }
        },

        setValue:function(valor){
            const numericValue = valor.replace(/[^0-9,]/g, "");
            const parts = numericValue.split(",");
            if (parts.length > 2) {
                valor = parts[0] + "," + parts[1];
            } else {
                valor = numericValue;
            }
            return valor;
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("codigo",this.strCodigo);
            formData.append("seccion",this.strSeccion);
            formData.append("vigencia",this.intVigencia);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_busqueda",tipoBusqueda);

            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/BancoProyectos/getBuscar",{method:"POST",body:formData});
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

        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                const data = objData.data;
                this.arrPlanes = objData.planes;
                this.arrLineas = objData.lineas;
                this.arrConsecutivos = objData.consecutivos;
                this.intConsecutivo = data.id;
                this.intEstado = data.estado;
                this.intPlanDesarrollo = data.pdt_id;
                this.selectLineas = data.lineas;
                this.objSector.codigo = data.sector;
                this.objPrograma.codigo = data.programa;
                this.objPrograma.codigo_subprograma = data.subprograma;
                this.arrIndicadores = data.indicadores;
            }else{
                window.location.href=base_url+'/planeacion/procesos/plan-indicativo/ver/'+objData.consecutivo;
            }
        },

        selectItem:function ({...data},type=""){
            this.arrIndicadores[this.intIndex].fuente.codigo = data.codigo;
            this.arrIndicadores[this.intIndex].fuente.nombre = data.nombre;
            this.isModalFuente = false;
            this.changeValor();
        },

        view:function(id){
            window.location.href=base_url+'/planeacion/procesos/plan-indicativo/ver/'+id
        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/planeacion/procesos/plan-indicativo/ver/'+id;
        },

        addItem:function(type="",data={}){
            const vueObj = this;
            if(type==""){
                let tipo = "Producto";
                let nombre = this.objProducto.nombre;
                let codigo = this.objProducto.codigo;
                let unidad = this.objProducto.unidad_medida;

                if(this.objIndicador.codigo != ""){
                    tipo = "Indicador";
                    nombre = this.objIndicador.nombre;
                    codigo = this.objIndicador.codigo;
                    unidad = this.objIndicador.unidad_medida;
                }

                let flag = this.arrIndicadores.filter(function(e){return e.codigo == codigo}).length > 0;
                if(flag){
                    Swal.fire("Atención",`El ${tipo}: ${codigo+" - "+nombre}, ya está agregado, intente con otro.`,"warning");
                    return false;
                }
                this.objMeta= {
                    tipo:tipo,
                    indicador:codigo,
                    codigo:"",
                    nombre:nombre,
                    cantidad:0,
                    unidad:unidad,
                    cuatrenio:this.arrCuatrenio,
                };

                const obj = {
                    codigo: codigo,
                    nombre:nombre,
                    tipo:tipo,
                    sector:this.objSector.codigo,
                    programa:this.objPrograma.codigo,
                    producto:this.objProducto.codigo,
                    indicador:this.objIndicador.codigo,
                    unidad:unidad,
                    meta: JSON.parse(JSON.stringify(this.objMeta)),
                    metas:[], 
                }
                this.arrIndicadores.push(obj);

            }else if(type=="meta"){
                let index = this.arrIndicadores.findIndex(function(e){return e.codigo == data.codigo;});
                let indicador = this.arrIndicadores[index];
                let meta = indicador.meta;
                let metas = indicador.metas;
                meta.codigo = meta.codigo.toUpperCase();

                let flag = metas.filter(function(e){return e.codigo == meta.codigo}).length > 0;
                if(flag){
                    Swal.fire("Atención!",`La meta con el código ${meta.codigo} para el ${indicador.nombre}, ya está agregado, intente con otro.`,"warning");
                    return false;
                }

                if(meta.cantidad <= 0 ){
                    Swal.fire("Atención!","La cantidad no puede ser menor o igual a 0","warning");
                    return false;
                }
                metas.push(JSON.parse(JSON.stringify(meta)));
                this.arrIndicadores[index].metas = metas;
            }
        },

        delItem:function(type="",data){
            if(type==""){
                let index = this.arrIndicadores.findIndex(function(e){return e.codigo == data.codigo;});
                this.arrIndicadores.splice(index,1);

            }else if(type=="meta"){
                let index = this.arrIndicadores.findIndex(function(e){return e.codigo == data.indicador;});
                let indicador = this.arrIndicadores[index];
                let metas = indicador.metas;
                let indexMeta = metas.findIndex(function(e){return e.codigo == data.codigo;});
                metas.splice(indexMeta,1);
                this.arrIndicadores[index].metas = metas;
            }
        },

        formatMoney:function(valor){
            valor = new String(valor);
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = valor.split(",");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            return decimalPart !== undefined
            ? `$${formattedInteger},${decimalPart}`
            : `$${formattedInteger}`;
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
    computed:{
        totalValor:function(){
            let total = 0;
            this.arrIndicadores.forEach(e => {
                total+=parseFloat(e.fuente.valor);
            });
            return total;
        },
    }
};
Vue.createApp(app).mount("#myapp");
