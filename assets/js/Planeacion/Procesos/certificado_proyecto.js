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
            isModalCertificadoProyecto:false,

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
            strTipoBusqueda:"",

            //Variables
            strNombre:"",
            strEntidad:"",
            strBpin:"",
            strObjeto:"",
            strFechaRegistro:new Date().toISOString().split("T")[0],
            strFechaActualizacion:"",
            strEstadoProyecto:"",
            intConsecutivo:"",
            strEstado:"S",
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
            objSector:{codigo:"",nombre:"",plan:""},
            objPrograma:{codigo:"",nombre:"",codigo_subprograma:"",nombre_subprograma:""},
            intIndex:"",
            arrRubros:[],
            
        };
    },
    mounted(){
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            //this.getData();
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
                        "consecutivo":vueObj.intConsecutivo,
                        "plan":vueObj.objSector.pdt_id,
                        "sector":vueObj.objSector.codigo,
                        "programa":vueObj.objPrograma.codigo,
                        "subprograma":vueObj.objPrograma.codigo_subprograma,
                        "bpin":vueObj.strBpin,
                        "objeto":vueObj.strObjeto,
                        "fecha_registro":vueObj.strFechaRegistro,
                        "fecha_actualizacion":vueObj.strFechaActualizacion,
                        "seccion":vueObj.intSeccion,
                        "dependencia":vueObj.intDependencia,
                        "estado_proyecto":vueObj.strEstadoProyecto,
                        "estado":vueObj.strEstado,
                        "rubros":vueObj.arrRubros,
                        "indicadores":vueObj.arrIndicadores,
                    }
                    const formData = new FormData();
                    formData.append("data",JSON.stringify(obj));

                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/planeacion/procesos/banco-proyectos/ver/'+objData.id;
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
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getDatosIniciales");
            const objData = await response.json();
            this.arrPlanes = objData.planes;
            this.arrSecciones = objData.secciones;
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            if(tipoBusqueda == "programas" && this.objSector.codigo == ""){
                this.isModalProgramas = false;
                Swal.fire("Atención!","Debe seleccionar un sector","warning");
                return false;
            }
            
            this.strTipoBusqueda = tipoBusqueda;
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("codigo",this.strCodigo);
            formData.append("vigencia",this.intVigencia);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_busqueda",tipoBusqueda);
            formData.append("sector",this.objSector.codigo);
            formData.append("buscar_sector",this.strSector);
            formData.append("buscar_programa",this.strPrograma);

            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getBuscar",{method:"POST",body:formData});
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
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                const data = objData.data;
                this.intConsecutivo = codigo;
                this.strBpin = data.bpin;
                this.strObjeto = data.objeto;
                this.strFechaRegistro = data.fecha_registro;
                this.strFechaActualizacion = data.fecha_actualizacion;
                this.strEstadoProyecto = data.estado_proyecto;
                this.strEstado = data.estado;
                this.arrSecciones = objData.secciones;
                this.arrDependencias = objData.dependencias;
                this.intSeccion = data.seccion; 
                this.intDependencia = data.dependencia;
                this.arrIndicadores = data.indicadores;
                this.arrRubros = data.rubros;
                this.arrConsecutivos = objData.consecutivos;

                this.objSector = {
                    codigo:data.sector,
                    nombre:data.nombre_sector,
                    pdt_id:data.plan
                };
                this.objPrograma = {
                    codigo:data.programa,
                    nombre:data.nombre_programa,
                    codigo_subprograma:data.subprograma,
                    nombre_subprograma:data.nombre_subprograma
                };
            }else{
                window.location.href=base_url+'/planeacion/procesos/banco-proyectos/ver/'+objData.consecutivo;
            }
        },

        selectItem:async function ({...data},type=""){
            if(type =="sectores"){
                this.objSector = data;
                this.objPrograma = {codigo:"",nombre:"",codigo_subprograma:"",nombre_subprograma:""},
                this.objProducto = {codigo:"",nombre:""},
                this.objIndicador = {codigo:"",nombre:""},
                this.isModalSectores = false;
                this.arrRubros = [];
                this.arrIndicadores = [];
            }else if(type =="programas"){
                this.objPrograma = data;
                this.isModalProgramas = false;
                const formData = new FormData();
                formData.append("programa",this.objPrograma.codigo);
                const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getIndicadores",{method:"POST",body:formData});
                const objData = await response.json();
                this.arrIndicadores = objData;
                this.arrRubros = [];
                
            }else if(type=="fuente"){
                this.arrIndicadores[this.intIndex].fuente.codigo = data.codigo;
                this.arrIndicadores[this.intIndex].fuente.nombre = data.nombre;
                this.isModalFuente = false;
                //this.changeValor();
            }
        },

        view:function(id){
            window.location.href=base_url+'/planeacion/procesos/banco-proyectos/ver/'+id
        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/planeacion/procesos/banco-proyectos/ver/'+id;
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
