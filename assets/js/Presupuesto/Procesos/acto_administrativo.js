import { formatNumber,cleanFormatNumber } from "../../utils/generales.js";
import Button from "../../Components/button.js";

const app = ({
    components:{
        "app-button":Button,
    },
    data() {
        return {

            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            arrBotones:[],
            errores:{},
            arrData:[],
            strBuscar:"",

            /* Variables */

            strFecha:new Date().toISOString().split("T")[0],
            intNumero:"",
            intTipoActo:"",
            intTipoAcuerdo:"",
            strDescripcion:"",
            intConsecutivo:"",
            intVigencia:"",
            strEstado:"",
            objValores:{
                "inicial":{"valor":0,"valor_formato":"$0"},
                "adicion":{"valor":0,"valor_formato":"$0"},
                "reduccion":{"valor":0,"valor_formato":"$0"},
                "traslado":{"valor":0,"valor_formato":"$0"},
            },
            strArchivo:"",
            intTipoActoAdministrativo:"",
            strLink:"",
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        this.intTipoActoAdministrativo = this.$refs.actoTipo.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }

        if(this.intTipoActoAdministrativo == 2){
            this.intTipoActo = 1;
            this.intTipoAcuerdo = "M"
        }
    },

    methods: {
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
                    const formData = new FormData();
                    
                    const data = {
                        "id":vue.intConsecutivo,
                        "tipo_acto":vue.intTipoActo,
                        "tipo_acuerdo":vue.intTipoAcuerdo,
                        "fecha":vue.strFecha,
                        "numero":vue.intNumero,
                        "descripcion":vue.strDescripcion,
                        "inicial":vue.objValores.inicial.valor,
                        "adicion":vue.objValores.adicion.valor,
                        "reduccion":vue.objValores.reduccion.valor,
                        "traslado":vue.objValores.traslado.valor,
                        "vigencia":vue.intVigencia,
                        "tipo_acto_administrativo":vue.intTipoActoAdministrativo
                    }

                    formData.append("data",JSON.stringify(data));
                    formData.append("archivo",vue.strArchivo);
                    
                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Presupuesto/Procesos/ActoAdministrativo/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(vue.intConsecutivo == ""){
                            setTimeout(function(){
                                vue.redirect(objData.id)
                            },1500);
                        }else{
                            vue.getEdit();
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                        vue.errores = objData.errores ? objData.errores : {};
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
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("tipo_acto_administrativo",this.intTipoActoAdministrativo);

            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Procesos/ActoAdministrativo/getBuscar",{method:"POST",body:formData,signal});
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
            formData.append("tipo_acto_administrativo",this.intTipoActoAdministrativo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Procesos/ActoAdministrativo/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                const data = objData.data;
                this.intConsecutivo = data.id;
                this.intNumero = data.consecutivo;
                this.intVigencia = data.vigencia;
                this.intTipoActo = data.tipo_acto;
                this.intTipoAcuerdo = data.tipo_acuerdo;
                this.strEstado = data.estado;
                this.strFecha = data.fecha;
                this.strDescripcion = data.descripcion;
                this.objValores = {
                    "inicial":{"valor":data.inicial,"valor_formato":formatNumber(data.inicial)},
                    "adicion":{"valor":data.adicion,"valor_formato":formatNumber(data.adicion)},
                    "reduccion":{"valor":data.reduccion,"valor_formato":formatNumber(data.reduccion)},
                    "traslado":{"valor":data.traslado,"valor_formato":formatNumber(data.traslado)},
                }
                this.strLink = data.archivo != "" ? base_url+"/assets/files/"+data.archivo : "";
                this.arrConsecutivos = objData.consecutivos;
            }else{
                this.redirect(objData.id)
            }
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
                    formData.append("tipo_acto_administrativo",vueObject.intTipoActoAdministrativo);
                    const response = await fetch(base_url+"/Presupuesto/Procesos/ActoAdministrativo/anular",{method:"POST",body:formData});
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

            this.redirect(id)
        },

        redirect:function(id){
            if(this.intTipoActoAdministrativo == 1){
                window.location.href=base_url+'/presupuesto/procesos/acto-administrativo/ver/'+id;
            }else{
                window.location.href=base_url+'/planeacion/procesos/acto-administrativo/ver/'+id;
            }
        },

        getBotones:function(){
            this.arrBotones = [];   
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        view(tipo="ver",id="",archivo=""){
            if(tipo == "ver"){
                window.open(this.strLink,'','');mypop.focus();
            }else if(tipo=="buscar"){
                window.open(base_url+"/assets/files/"+archivo,'','');mypop.focus();
            }else{
                this.redirect(id)
            }
        },

        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
        },

        uploadFile:function(event){
            this.strArchivo = event.target.files[0];
        },
    },
})
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");