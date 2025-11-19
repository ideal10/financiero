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
            //Otros
            isLoading:false,

            //Modales
            isModalSectores:false,
            isModalProgramas:false,
            isModalProductos:false,
            isModalIndicadores:false,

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
            strSeccion:"",
            intVigencia:"",

            //Variables
            objSector:{codigo:"",nombre:""},
            objPrograma:{codigo:"",nombre:"",codigo_subprograma:"",nombre_subprograma:""},
            objProducto:{codigo:"",nombre:""},
            objIndicador:{codigo:"",nombre:""},
            strNombre:"",
            intConsecutivo:"",
            intEstado:"S",
            intPlanDesarrollo:"",
            intPlanVigenciaInicial:"",
            strEntidad:"",
            selectLineas:[],
            errores:[],
            arrConsecutivos:[],
            arrSectores:[],
            arrPlanes:[],
            arrLineas:[],
            arrIndicadores:[],
            objMeta:{tipo:"",indicador:"",codigo:"",nombre:"",cantidad:0,unidad:""},
            arrCuatrenio:[],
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
                    let obj = {
                        "estado":vueObj.intEstado,
                        "consecutivo":vueObj.intConsecutivo,
                        "indicadores":vueObj.arrIndicadores,
                        "lineas":vueObj.selectLineas,
                        "plan":vueObj.intPlanDesarrollo,
                    }
                    const formData = new FormData();
                    formData.append("data",JSON.stringify(obj));

                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    console.log(objData);
                    vueObj.isLoading = false;
                    /* if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/parametrizacion/presupuesto/dependencias/ver/'+objData.id;
                            },1500);
                        }else{
                            vueObj.getEdit();
                        }
                    }else{
                        if(objData.errores){
                            vueObj.errores = objData.errores;
                        }else{
                            vueObj.errores =[];
                        }
                        Swal.fire("Error",objData.msg,"error");
                    } */
                }
            });
        },

        getData:async function(){
            const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/getDatosIniciales");
            const objData = await response.json();
            this.arrSectores = objData.sectores;
            this.arrPlanes = objData.planes;
        },

        getLineasEstrategicas:async function(){
            const formData = new FormData();
            formData.append("id_plan",this.intPlanDesarrollo);
            const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/getLineasEstrategicas",{method:"POST",body:formData});
            const objData = await response.json();

            const obj = this;
            this.arrLineas = objData;
            let vigenciaInicial = parseInt(this.arrPlanes.filter(function(e){return e.id == obj.intPlanDesarrollo;})[0].vigencia_inicial);
            
            for (let i = vigenciaInicial; i < vigenciaInicial+4; i++) { this.arrCuatrenio.push(i); }
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            if((tipoBusqueda == "sectores" || tipoBusqueda == "programas") && this.arrIndicadores.length > 0){
                this.isModalProgramas = false;
                this.isModalSectores = false;
                Swal.fire("Atención!","Ya hay indicadores y/o productos agregados, eliminelos para cambiar de sector o programa","warning");
                return false;
            }
            if(tipoBusqueda == "programas" && this.objSector.codigo == ""){
                this.isModalProgramas = false;
                Swal.fire("Atención!","Debe seleccionar un sector","warning");
                return false;
            }

            if(tipoBusqueda == "productos" && this.objPrograma.codigo == ""){
                this.isModalProductos = false;
                Swal.fire("Atención!","Debe seleccionar un programa","warning");
                return false;
            }

            if(tipoBusqueda == "indicadores" && this.objProducto.codigo == ""){
                this.isModalIndicadores = false;
                Swal.fire("Atención!","Debe seleccionar un producto","warning");
                return false;
            }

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
            formData.append("sector",this.objSector.codigo);
            formData.append("programa",this.objPrograma.codigo);
            formData.append("producto",this.objProducto.codigo);

            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/getBuscar",{method:"POST",body:formData});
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
            const response = await fetch(base_url+"/Parametrizacion/Presupuesto/Dependencias/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                this.arrConsecutivos = objData.consecutivos;
                this.arrSecciones = objData.secciones;
                this.arrEntidades = objData.entidades;
                this.intConsecutivo = objData.data.id;
                this.strNombre = objData.data.nombre;
                this.strCodigo = objData.data.id_seccion_presupuestal;
                this.strEntidad = objData.data.aesgpriet;
                this.intSeccion = objData.data.id_unidad_ejecutora;
                this.intVigencia = objData.data.vigencia;
                this.intEstado = objData.data.estado;
            }else{
                window.location.href=base_url+'/parametrizacion/presupuesto/dependencias/ver/'+objData.consecutivo;
            }
        },

        selectItem:function ({...data},type=""){
            if(type =="sectores"){
                this.objSector = data;
                this.objPrograma = {codigo:"",nombre:"",codigo_subprograma:"",nombre_subprograma:""},
                this.objProducto = {codigo:"",nombre:""},
                this.objIndicador = {codigo:"",nombre:""},
                this.isModalSectores = false;
            }else if(type =="programas"){
                this.objPrograma = data;
                this.objProducto = {codigo:"",nombre:""},
                this.objIndicador = {codigo:"",nombre:""},
                this.isModalProgramas = false;
            }else if(type =="productos"){
                this.objProducto = data;
                this.isModalProductos = false;
            }else if(type =="indicadores"){
                this.objIndicador = data;
                this.isModalIndicadores = false;
            }
        },

        view:function(id){
            window.location.href=base_url+'/parametrizacion/presupuesto/dependencias/ver/'+id
        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/parametrizacion/presupuesto/dependencias/ver/'+id;
        },

        addItem:function(type="",data={}){
            const vueObj = this;
            if(type==""){
                let tipo = "Producto";
                let nombre = this.objProducto.nombre;
                let codigo = this.objProducto.codigo;

                if(this.objIndicador.codigo != ""){
                    tipo = "Indicador";
                    nombre = this.objIndicador.nombre;
                    codigo = this.objIndicador.codigo;
                }

                let flag = this.arrIndicadores.filter(function(e){return e.codigo == codigo}).length > 0;
                if(flag){
                    Swal.fire("Atención",`El ${nombre}, ya está agregado, intente con otro.`,"warning");
                    return false;
                }
    
                const obj = {
                    codigo: codigo,
                    nombre:nombre,
                    tipo:tipo,
                    sector:this.objSector,
                    programa:this.objPrograma,
                    producto:this.objProducto,
                    indicador:this.objIndicador,
                    unidad_medida:this.objIndicador.unidad_medida,
                    metas:[], 
                }
                this.arrIndicadores.push(obj);
                
                this.objMeta.indicador = this.objIndicador.codigo;
                this.objMeta.unidad = this.objIndicador.unidad_medida;
                this.objMeta.nombre = this.objIndicador.nombre;
                this.objMeta.tipo = tipo;

            }else if(type=="meta"){
                let index = this.arrIndicadores.findIndex(function(e){return e.codigo == data.codigo;});
                let indicador = this.arrIndicadores[index];
                let metas = indicador.metas;
                vueObj.objMeta.codigo = vueObj.objMeta.codigo.toUpperCase();

                let flag = metas.filter(function(e){return e.codigo == vueObj.objMeta.codigo}).length > 0;
                if(flag){
                    Swal.fire("Atención",`La meta con el código ${vueObj.objMeta.codigo} para el ${indicador.nombre}, ya está agregado, intente con otro.`,"warning");
                    return false;
                }
                metas.push(this.objMeta);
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

        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        changePlan:function(){

        }
    }
};
Vue.createApp(app).mount("#myapp");
