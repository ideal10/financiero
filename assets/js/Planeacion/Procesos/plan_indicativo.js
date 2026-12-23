import Button from "../../Components/button.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../Components/multiselect/multiselect.js";
import { formularioPlaneacion } from "./formulario_comun.js";
const app = {
    mixins:[formularioPlaneacion],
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
            strSector:"",
            strPrograma:"",
            strSubprograma:"",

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
            currentController:null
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
    computed:{
        formulario:function(){
            return [String(this.intPlanDesarrollo),this.selectLineas.map(String).sort(),this.intEstado,this.arrIndicadores];
        },
        requisitos:function(){
            return [
                {nombre:"Plan de desarrollo",listo:this.intPlanDesarrollo != ""},
                {nombre:"Al menos una línea estratégica",listo:this.selectLineas.length > 0},
                {nombre:"Al menos un indicador",listo:this.arrIndicadores.length > 0},
            ];
        },
        pendiente:function(){
            const sinAgregar = this.arrIndicadores.filter(e => e.meta.codigo.trim() != "").map(e => e.meta.codigo);
            return sinAgregar.length > 0 ? `No ha agregado esta meta y no se guardará: ${sinAgregar.join(", ")}.` : "";
        },
        nombrePlan:function(){
            const plan = this.arrPlanes.find(e => e.id == this.intPlanDesarrollo);
            return plan ? plan.nombre+" ("+plan.periodo+")" : "";
        },
        nombresLineas:function(){
            const elegidas = this.selectLineas.map(String);
            return this.arrLineas.filter(e => elegidas.includes(String(e.id))).map(e => e.nombre);
        },
        totalMetas:function(){
            return this.arrIndicadores.reduce((total,e) => total + e.metas.length,0);
        },
        indicadoresSinMetas:function(){
            return this.arrIndicadores.filter(e => e.metas.length === 0).length;
        },
        metasSinProgramar:function(){
            return this.arrIndicadores.reduce((total,e) => total + e.metas.filter(meta => !this.estaProgramada(meta)).length,0);
        },
    },
    methods: {

        /** Alguno de los años de la meta tiene cantidad. */
        estaProgramada:function(meta){
            return meta.cuatrenio.some(e => Number(e.cantidad) > 0);
        },

        /** Abre un buscador sin el texto que quedó del anterior. */
        abrirCatalogo:function(tipo,modal){
            this.strBuscar = "";
            this.arrData = [];
            this[modal] = true;
            this.getSearch(1,tipo);
        },

        quitarIndicador:async function(data){
            const texto = data.metas.length > 0 ? `También se quitan sus ${data.metas.length} meta(s). Los proyectos que las usen las pierden al volverse a guardar.` : "";
            if(await this.confirmarQuitar("¿Quitar el indicador?",texto)){
                this.delItem("",data);
            }
        },

        quitarMeta:async function(meta){
            if(await this.confirmarQuitar(`¿Quitar la meta ${meta.codigo}?`,"Los proyectos que la usen la pierden al volverse a guardar.")){
                this.delItem("meta",meta);
            }
        },

        save:async function(){
            if(!this.estaCompleto()){
                return false;
            }
            const vueObj = this;
            Swal.fire({
                title:"¿Está seguro de guardar?",
                text:this.pendiente,
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){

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
                    try {
                        const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/guardar",{method:"POST",body:formData});
                        const objData = await response.json();
                        vueObj.isLoading = false;

                        if(objData.status){
                            vueObj.errores = [];
                            vueObj.marcarGuardado();
                            Swal.fire("Guardado",objData.msg,"success");
                            if(objData.id && vueObj.intConsecutivo == 0){
                                setTimeout(function(){
                                    vueObj.permitirSalida();window.location.href=base_url+'/planeacion/procesos/plan-indicativo/ver/'+objData.id;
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
                    } catch (error) {
                        vueObj.isLoading = false;
                        Swal.fire("Error","Ocurrió un error al comunicarse con el servidor. Intente nuevamente.","error");
                    }
                }
            });
        },

        getData:async function(){
            const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/getDatosIniciales");
            const objData = await response.json();
            this.arrPlanes = objData.planes;
            if(this.arrPlanes.length === 1){
                this.intPlanDesarrollo = this.arrPlanes[0].id;
                await this.getLineasEstrategicas();
            }
            this.marcarGuardado();
        },

        getLineasEstrategicas:async function(){
            this.arrLineas = [];
            this.selectLineas = [];
            this.arrCuatrenio = [];

            if (!this.intPlanDesarrollo) {
                return;
            }

            const formData = new FormData();
            formData.append("id_plan", this.intPlanDesarrollo);
            const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/getLineasEstrategicas",{method:"POST",body:formData});
            const objData = await response.json();

            this.arrLineas = objData;
            const planSeleccionado = this.arrPlanes.find(e => e.id == this.intPlanDesarrollo);
            if (planSeleccionado) {
                const vigenciaInicial = parseInt(planSeleccionado.vigencia_inicial, 10);
                const vigenciaFinal = planSeleccionado.vigencia_final
                    ? parseInt(planSeleccionado.vigencia_final, 10)
                    : vigenciaInicial + 3;

                for (let i = vigenciaInicial; i <= vigenciaFinal; i++) {
                    this.arrCuatrenio.push({ "periodo": i, "cantidad": 0, "observaciones": "" });
                }
            }
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            if (this.currentController) {
                this.currentController.abort();
            }
            this.currentController = new AbortController();
            const { signal } = this.currentController;

            if((tipoBusqueda == "sectores" || tipoBusqueda == "programas" || tipoBusqueda == "productos" 
                || tipoBusqueda == "indicadores") && this.intPlanDesarrollo ==""){
                this.isModalProgramas = false;
                this.isModalSectores = false;
                this.isModalProductos = false;
                this.isModalIndicadores = false;
                Swal.fire("Atención!","Debe seleccionar el plan de desarrollo","warning");
                return false;
            }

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
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_busqueda",tipoBusqueda);
            formData.append("sector",this.objSector.codigo);
            formData.append("programa",this.objPrograma.codigo);
            formData.append("producto",this.objProducto.codigo);
            formData.append("buscar_sector",this.strSector);
            formData.append("buscar_programa",this.strPrograma);
            formData.append("buscar_subprograma",this.strSubprograma);

            this.isLoading = true;
            try {
                const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/getBuscar",{method:"POST",body:formData,signal});
                const objData = await response.json();
                this.isLoading = false;
                this.arrData = objData.data;
                this.isCargado = true;
                this.intInicioPagina  = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.getBotones();
            } catch (error) {
                if (error.name !== "AbortError") {
                    this.isLoading = false;
                    Swal.fire("Error","No fue posible realizar la búsqueda. Intente nuevamente.","error");
                }
            }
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
            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/PlanIndicativo/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                const data = objData.data;
                this.arrPlanes = objData.planes;
                this.arrLineas = objData.lineas;
                this.arrConsecutivos = objData.consecutivos;
                this.intConsecutivo = data.id;
                this.intEstado = data.estado;
                this.intPlanDesarrollo = data.pdt_id;
                this.selectLineas = data.lineas;
                this.objSector = {codigo:data.sector,nombre:data.nombre_sector};
                this.objPrograma.codigo = data.programa;
                this.objPrograma.nombre = data.nombre_programa;
                this.objPrograma.codigo_subprograma = data.subprograma;
                this.arrIndicadores = data.indicadores;
                this.arrCuatrenio = data.cuatrenio;
                this.arrAbiertos = this.arrIndicadores.slice(0,1).map(e => e.codigo);
                this.marcarGuardado();
            }else{
                window.location.href=base_url+'/planeacion/procesos/plan-indicativo/ver/'+objData.consecutivo;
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
                this.objIndicador = {codigo:"",nombre:""},
                this.objProducto = data;
                this.isModalProductos = false;
            }else if(type =="indicadores"){
                this.objIndicador = data;
                this.isModalIndicadores = false;
            }
        },

        changeStatus:function(id){
            this.anularRegistro("PlanIndicativo",id,"¿Está seguro de inactivar el plan indicativo?","Sus metas no se podrán elegir en el banco de proyectos. Se puede reactivar cambiando el estado.");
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
            if(type==""){
                
                if(this.objIndicador.codigo == ""){
                    Swal.fire("Atención",`Debe seleccionar el indicador.`,"warning");
                    return false;
                }

                let tipo = "Indicador";
                let nombre = this.objIndicador.nombre;
                let codigo = this.objIndicador.codigo;
                let unidad = this.objIndicador.unidad_medida;

                let flag = this.arrIndicadores.filter(function(e){return e.codigo == codigo}).length > 0;
                if(flag){
                    Swal.fire("Atención",`El ${tipo}: ${codigo+" - "+nombre}, ya está agregado, intente con otro.`,"warning");
                    return false;
                }
                this.objMeta= {
                    tipo:tipo,
                    indicador:codigo,
                    codigo:"",
                    tipo_linea:"",
                    tendencia:"",
                    linea_base:0,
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
                this.arrAbiertos.push(codigo);
                this.objIndicador = {codigo:"",nombre:""};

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

                if(meta.codigo.trim() == "" || meta.nombre.trim() == ""){
                    Swal.fire("Atención!","Complete el código y nombre de la meta.","warning");
                    return false;
                }

                if(meta.tendencia == "" || meta.tipo_linea == ""){
                    Swal.fire("Atención!","Seleccione la tendencia y el tipo de meta.","warning");
                    return false;
                }

                metas.push(JSON.parse(JSON.stringify(meta)));
                this.arrIndicadores[index].metas = metas;
                this.arrIndicadores[index].meta = {
                    tipo: indicador.tipo,
                    indicador: indicador.codigo,
                    codigo: "",
                    tipo_linea: "",
                    tendencia: "",
                    linea_base: 0,
                    nombre: indicador.nombre,
                    cantidad: 0,
                    unidad: indicador.unidad,
                    cuatrenio: JSON.parse(JSON.stringify(this.arrCuatrenio)),
                };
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

        formatCodigo:function(codigo, patron, separador = ".") {
            codigo = String(codigo ?? "");
            let posicion = 0;
            let resultado = [];

            for (let longitud of patron) {
                resultado.push(codigo.substr(posicion, longitud));
                posicion += longitud;
            }

            return resultado.join(separador);
        }

    }
};
Vue.createApp(app).mount("#myapp");
