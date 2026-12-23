import Button from "../../Components/button.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../Components/multiselect/multiselect.js";
import { formatNumber } from "../../utils/generales.js";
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
            vue:"",
            //Otros
            isLoading:false,

            //Modales
            isModalBancoProyectos:false,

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
            intConsecutivo:"",
            strEstado:"S",
            errores:[],
            arrConsecutivos:[],
            arrSectores:[],
            arrProgramas:[],
            objProyecto:{},
            strFecha:new Date().toISOString().split("T")[0],
            arrOpcionesEstado:[
                {nombre:"Viabilizado",valor:"viabilizado"},
                {nombre:"Priorizado",valor:"priorizado"},
                {nombre:"Desactualizado",valor:"desactualizado"},
                {nombre:"No viabilizado",valor:"no viabilizado"},
                {nombre:"Actualizado",valor:"actualizado"}
            ],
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
    methods: {

        /** Abre un buscador sin el texto que quedó del anterior. */
        abrirCatalogo:function(tipo,modal){
            this.strBuscar = "";
            this.arrData = [];
            this[modal] = true;
            this.getSearch(1,tipo);
        },

        /** Al centavo: las sumas llegan con decimales de más. */
        dinero:function(valor){
            return formatNumber(Math.round((Number(valor) || 0) * 100) / 100);
        },

        save:async function(){
            if (this.intConsecutivo > 0 && this.strEstado !== "S") {
                Swal.fire("Atención!","No es posible modificar una inscripción anulada o con certificados expedidos.","warning");
                return false;
            }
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
                    const formData = new FormData();
                    vueObj.objProyecto['fecha'] = vueObj.strFecha;
                    vueObj.objProyecto['consecutivo'] = vueObj.intConsecutivo;
                    formData.append("data",JSON.stringify(vueObj.objProyecto));

                    vueObj.isLoading = true;
                    try {
                        const response = await fetch(base_url+"/Planeacion/Procesos/InscripcionProyecto/guardar",{method:"POST",body:formData});
                        const objData = await response.json();
                        vueObj.isLoading = false;

                        if(objData.status){
                            vueObj.errores = [];
                            vueObj.marcarGuardado();
                            Swal.fire("Guardado",objData.msg,"success");
                            if(objData.id && vueObj.intConsecutivo == 0){
                                setTimeout(function(){
                                    vueObj.permitirSalida();window.location.href=base_url+'/planeacion/procesos/inscripcion-proyecto/ver/'+objData.id;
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
            const response = await fetch(base_url+"/Planeacion/Procesos/InscripcionProyecto/getDatosIniciales");
            const objData = await response.json();
            this.arrSectores = objData.sectores;
            this.marcarGuardado();
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            if (this.currentController) {
                this.currentController.abort();
            }
            this.currentController = new AbortController();
            const { signal } = this.currentController;

            this.strTipoBusqueda = tipoBusqueda;
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("consecutivo",this.intConsecutivo);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_busqueda",tipoBusqueda);
            formData.append("buscar_sector",this.strSector);
            formData.append("buscar_programa",this.strPrograma);

            this.isLoading = true;
            try {
                const response = await fetch(base_url+"/Planeacion/Procesos/InscripcionProyecto/getBuscar",{method:"POST",body:formData,signal});
                const objData = await response.json();
                this.isLoading = false;
                this.arrData = objData.data;
                this.isCargado = true;
                this.intInicioPagina  = objData.start_page;
                this.intTotalBotones = objData.limit_page;
                this.intTotalPaginas = objData.total_pages;
                this.arrProgramas = objData.programas;
                this.getBotones();
            } catch (error) {
                if (error.name !== "AbortError") {
                    this.isLoading = false;
                    Swal.fire("Error","No fue posible realizar la búsqueda. Intente nuevamente.","error");
                }
            }
        },

        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/InscripcionProyecto/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                this.objProyecto = objData.data;
                this.objProyecto['consecutivo'] = this.objProyecto.id_certificado;
                this.strEstado = this.objProyecto.estado_inscripcion;
                this.strFecha = this.objProyecto.fecha;
                this.intConsecutivo = this.objProyecto.id_certificado;
                this.arrConsecutivos =  objData.consecutivos;
                this.marcarGuardado();
            }else{
                window.location.href=base_url+'/planeacion/procesos/inscripcion-proyecto/ver/'+objData.consecutivo;
            }
        },

        changeStatus:function(id){
            this.anularRegistro("InscripcionProyecto",id,"¿Está seguro de anular la inscripción?","El proyecto queda sin inscribir y no se puede reactivar: habrá que inscribirlo de nuevo.");
        },

        imprimir:function(id){
            window.open(base_url+"/planeacion/procesos/inscripcion-proyecto/pdf/"+id,"_blank");
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        selectItem:async function ({...data},type=""){
            if(type =="banco_proyectos"){
                this.objProyecto = data;
                this.objProyecto['valor'] = 0;
                this.objProyecto['valor_formato'] = this.formatMoney(0);
                this.isModalBancoProyectos = false;
            }
        },

        view:function(id){
            window.location.href=base_url+'/planeacion/procesos/inscripcion-proyecto/ver/'+id
        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/planeacion/procesos/inscripcion-proyecto/ver/'+id;
        },

        setValue:function(event){
            const input = event.target.value;
            const numericValue = input.replace(/[^0-9,]/g, "");
            const parts = numericValue.split(",");
            this.objProyecto.valor = numericValue;
            if (parts.length > 2) {
                this.objProyecto.valor = parts[0] + "," + parts[1];
            } else {
                this.objProyecto.valor = numericValue;
            }
        },

        formatMoney:function(valor){
            return formatNumber(valor);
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
    },
    computed:{
        formulario:function(){
            return [this.strFecha,this.objProyecto.id ?? ""];
        },
        pendiente:() => "",
        requisitos:function(){
            return [
                {nombre:"Fecha de inscripción",listo:!!this.strFecha},
                {nombre:"Proyecto del banco",listo:!!this.objProyecto.bpin},
            ];
        },
        valorProyecto:function() {
            let format =this.formatMoney(0);
            if(this.objProyecto.valor){
                format = this.formatMoney(this.objProyecto.valor);
            }
            return format;
        },
    }
};
Vue.createApp(app).mount("#myapp");
