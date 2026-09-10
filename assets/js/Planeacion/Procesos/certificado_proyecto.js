import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber,formatCode } from "../../utils/generales.js";
const app = {
    components:{
        "app-button":Button,
    },
    data() {
        return {
            //Otros
            isLoading:false,

            //Modales
            isModalProyectos:false,
            isModalSolicitudes:false,
            isModalIndicadores:false,
            isModalMetas:false,
            isModalFuentes:false,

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
            strDescripcion:"",
            strSector:"",
            strPrograma:"",
            strTipoBusqueda:"",
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            arrSectores:[],
            arrProgramas:[],

            //Variables
            intConsecutivo:"",
            intValor:0,
            intSolicita:"",
            strEstado:"S",
            strObjeto:"",
            errores:[],
            arrConsecutivos:[],
            arrDetalle:[],
            arrIndicadores:[],
            arrMetas:[],
            arrFuentes:[],
            arrProyectos:[],
            objSolicitud:{codigo:"",fecha_solicitud:"",fecha_vencimiento:"",detalle:[],total:0},
            strFecha:new Date().toISOString().split("T")[0],
            currentController:null
            
        };
    },
    async mounted(){
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            await this.getDatosIniciales();
            await this.getSearch();
        }
    },
    methods: {
        getDatosIniciales:async function(){
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getDatosIniciales");
            const objData = await response.json();

            this.arrSectores = objData.sectores;
            this.arrProgramas = objData.programas;
        },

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
                    vueObj.objSolicitud.fecha_certificado = vueObj.strFecha
                    vueObj.objSolicitud.consecutivo = vueObj.intConsecutivo;

                    const formData = new FormData();
                    formData.append("data",JSON.stringify(vueObj.objSolicitud));

                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        if(objData.errores){
                            vueObj.objSolicitud = objData.errores;
                        }
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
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
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("codigo",this.strCodigo);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_busqueda",tipoBusqueda);
            formData.append("buscar_sector",this.strSector);
            formData.append("buscar_programa",this.strPrograma);

            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getBuscar",{method:"POST",body:formData,signal});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
        },

        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                const data = objData.data;
                this.arrConsecutivos =  objData.consecutivos;
                this.objSolicitud = data.solicitud;
                this.intConsecutivo = data.consecutivo;
                this.strFecha = data.fecha;
                this.strEstado = data.estado;
                
            }else{
                window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+objData.consecutivo;
            }
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        getDetalle: async function(type,data){
            const vue = this;
            if(type=="indicadores"){
                this.arrIndicadores = data.indicadores.filter(function(e){
                    return vue.objSolicitud.proyecto.bpin == e.bpin && vue.objSolicitud.proyecto.dependencia == e.dependencia
                    && vue.objSolicitud.proyecto.seccion == e.seccion;
                });
                this.isModalIndicadores = true;
            }else if(type=="metas"){
                this.arrMetas = data.indicador.metas;
                this.isModalMetas = true;

            }else if(type=="fuentes"){
                this.arrFuentes = data.fuentes;
                
                const formData = new FormData();
                formData.append("fuentes",JSON.stringify(this.arrFuentes));
                formData.append("bpin", data.bpin);
                formData.append("indicador", data.indicador);
                formData.append("seccion", data.seccion);
                formData.append("dependencia", data.dependencia);
                formData.append("meta", data.codigo);

                this.isLoading = true;
                const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getSaldosFuentes",{method:"POST",body:formData});
                const objData = await response.json();
                this.isLoading = false;

                this.arrFuentes = objData;
                this.isModalFuentes = true;
            }
        },

        selectItem:async function (data,type=""){
            this.isModalSolicitudes = false;
            const formData = new FormData();
            formData.append("id",data.id);
            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getSolicitud",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                this.objSolicitud = objData.data;
                this.updateTotalFuentes();
            }else{
                Swal.fire("Error",objData.msg,"error");
            }
        },

        view:function(id){
            window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+id
        },

        changeStatus:function(id){
            const vueObject = this;
            Swal.fire({
                title:"¿Estás seguro de anular?",
                text:"Tendrás que volverlo a hacer...",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("id",id);
                    const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/changeEstado",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        vueObject.getSearch();
                        Swal.fire(objData.msg,"","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    vueObject.getSearch();
                }
            });

        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+id;
        },
    },
    computed:{
        filterProgramas: function(){
            const sector = this.strSector;
            if(this.arrProgramas.length > 0){
                
                const arrProgramas = this.arrProgramas.filter(function(e){
                    return e.sector == sector;
                });

                return arrProgramas;
            }else{
                return [];
            }
        }
    }
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.config.globalProperties.$formatCode = formatCode;
App.mount("#myapp");
