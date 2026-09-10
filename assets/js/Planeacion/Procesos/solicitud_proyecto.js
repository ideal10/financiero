import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber,formatCode } from "../../utils/generales.js";
const app = {
    components:{
        "app-button":Button,
    },
    data() {
        return {
            vue:"",
            //Otros
            isLoading:false,

            //Modales
            isModalBancoProyectos:false,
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
            arrProgramasFiltro:[],
            arrSectoresFiltro:[],

            //Filtros
            strBuscar:"",
            strCodigo:"",
            strDescripcion:"",
            strSector:"",
            strPrograma:"",
            strTipoBusqueda:"",
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],

            //Variables
            intConsecutivo:"",
            intValor:0,
            intTotal:0,
            intBpin:0,
            strIndicador:"",
            strMeta:"",
            intSolicita:"",
            strEstado:"S",
            strObjeto:"",
            objError:{},
            arrConsecutivos:[],
            arrDetalle:[],
            arrAreas:[],
            arrProgramas:[],
            arrSectores:[],
            arrIndicadores:[],
            arrMetas:[],
            arrFuentes:[],
            objProyecto:{},
            strFecha:new Date().toISOString().split("T")[0],
            strFechaVencimiento:"",
            strSector:"",
            strPrograma:"",
            currentController:null,

            objVigenciaFutura:{
                "numero":"",
                "objeto":"",
                "vigencia":"",
                "sector":"",
                "fuente":"",
                "proyecto":"",
                "valor":0,
                "valor_formato":"$0",
                "detalle":[]
            }
        };
    },
    async mounted(){
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            await this.getDatosIniciales();
            await this.getSearch();
        }else{
            this.getData();
        }
    },
    methods: {

        getDatosIniciales:async function(){
            const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/getDatosIniciales");
            const objData = await response.json();

            this.arrSectoresFiltro = objData.sectores;
            this.arrProgramasFiltro = objData.programas;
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
                    const obj = {
                        consecutivo:vueObj.intConsecutivo,
                        fecha_solicitud:vueObj.strFecha,
                        fecha_vencimiento: vueObj.strFechaVencimiento,
                        solicita:vueObj.intSolicita,
                        objeto:vueObj.strObjeto,
                        detalle:vueObj.arrDetalle,
                        total:vueObj.updateTotalFuentes(),
                        vigencias_futuras:vueObj.objVigenciaFutura
                    }
                    const formData = new FormData();
                    formData.append("data",JSON.stringify(obj));

                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/planeacion/procesos/solicitud-proyecto/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        vueObj.objError = objData.errores;
                        vueObj.arrDetalle = objData.errores.detalle;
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
            formData.append("bpin",this.intBpin);
            formData.append("indicador",this.strIndicador);
            formData.append("meta",this.strMeta);
            formData.append("sector",this.strSector);
            formData.append("programa",this.strPrograma);

            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/getBuscar",{method:"POST",body:formData,signal});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.arrProgramas = objData.programas;
            this.arrSectores = objData.sectores;
            this.getBotones();
        },

        getData:async function(){
            const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/getDatosIniciales");
            const objData = await response.json();
            this.arrAreas = objData.areas;
        },

        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                const data = objData.data;
                this.arrConsecutivos =  objData.consecutivos;
                this.arrDetalle = data.detalle[0].bpin == null ? []: data.detalle;
                this.arrAreas = objData.areas;
                this.intConsecutivo = data.id;
                this.intSolicita = data.solicita;
                this.strFecha = data.fecha_solicitud;
                this.strFechaVencimiento = data.fecha_vencimiento;
                this.strObjeto = data.objeto;
                this.strEstado = data.estado;
                this.objSector = {codigo:data.codigo_sector,nombre:data.nombre_sector,pdt_id:data.pdt_id};
                this.objPrograma = {codigo:data.codigo_programa,nombre:data.nombre_programa};

                this.objVigenciaFutura = {
                    "numero":data.numero_vigencia_futura,
                    "objeto":data.objeto_vigencia_futura,
                    "vigencia":"",
                    "sector":"",
                    "fuente":"",
                    "proyecto":"",
                    "valor":0,
                    "valor_formato":"$0",
                    "detalle":data.vigencias_futuras
                }
            }else{
                window.location.href=base_url+'/planeacion/procesos/solicitud-proyecto/ver/'+objData.consecutivo;
            }
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        getDetalle:function(data,type="indicadores"){
            if(type=="indicadores"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == data})[0];
                this.arrIndicadores = proyecto.indicadores;
            }else if(type=="metas"){
                this.arrMetas = data.metas;
            }else if(type=="fuentes"){
                this.arrFuentes = data.fuentes;
            }
        },

        selectItem:function ({...data},type=""){
            const vue = this;
            if(type =="banco_proyectos"){
                this.objProyecto = {
                    id:data.id,
                    bpin:data.bpin,
                    objeto:data.objeto,
                    indicadores_seleccionados:[],
                    sector:{codigo:data.sector,nombre:data.nombre_sector},
                    programa:{codigo:data.programa,nombre:data.nombre_programa},
                    indicador:{proyecto_id:data.id,codigo:"",nombre:""},
                };
                this.isModalBancoProyectos = false;
            }else if(type=="indicadores"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == vue.intBpin})[0];
                proyecto.indicador = {
                    proyecto_id:data.proyecto_id,
                    codigo:data.codigo,
                    nombre:data.nombre,
                    unidad:data.unidad_medida,
                    metas_seleccionadas:[],
                    meta:{proyecto_id:data.proyecto_id,codigo:"",nombre:""},
                    actividades:data.actividades,
                    actividad:"",
                };
                this.isModalIndicadores = false;
            }else if(type=="metas"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == vue.intBpin})[0];
                const arrIndicadores = proyecto.indicadores_seleccionados;
                const indicador = arrIndicadores.filter(function(e){return e.codigo == vue.strIndicador})[0];
                indicador.meta = {
                    indicador:data.indicador,
                    proyecto_id:data.proyecto_id,
                    codigo:data.codigo,
                    nombre:data.nombre,
                    fuentes_seleccionadas:[],
                    fuente:{proyecto_id:data.proyecto_id,codigo:"",nombre:"",valor:0,valor_formato:0},
                };
                this.isModalMetas = false;
            }else if(type=="fuentes"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == vue.intBpin})[0];
                const arrIndicadores = proyecto.indicadores_seleccionados;
                const indicador = arrIndicadores.filter(function(e){return e.codigo == vue.strIndicador})[0];
                const meta = indicador.metas_seleccionadas.filter(function(e){return e.codigo == vue.strMeta})[0];
                data.valor_formato = formatNumber(data.valor);
                meta.fuente = data;
                this.isModalFuentes = false;
            }
        },

        addItem:function(type="banco_proyectos",data={}){
            const vue = this;
            if(type=="banco_proyectos"){
                if(this.objProyecto.bpin == ""){
                    Swal.fire("Atención!","Debe seleccionar un proyecto bpin","warning");
                    return false;
                }
    
                const validarDetalle = this.arrDetalle.filter(function(e){ return e.id == vue.objProyecto.id;});
                if(validarDetalle.length > 0){
                    Swal.fire("Atención!","Este proyecto ya fue agregado, intente con otro.","warning");
                    return false;
                }
    
                let obj = this.objProyecto;
                this.arrDetalle.push(JSON.parse(JSON.stringify(obj)));
            }else if(type=="indicador"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == vue.intBpin})[0];
                const arrIndicadores = proyecto.indicadores_seleccionados;
                const validarDetalle = arrIndicadores.filter(function(e){ return e.codigo == data.codigo;});

                if(validarDetalle.length > 0){
                    Swal.fire("Atención!","Este indicador ya fue agregado, intente con otro.","warning");
                    return false;
                }

                arrIndicadores.push(JSON.parse(JSON.stringify(data)));
                proyecto.indicadores_seleccionados = arrIndicadores;
            }else if(type=="actividades"){
                const indicador = data;
                const arrActividades = indicador.actividades;
                const actividad = {
                    descripcion:indicador.actividad,
                    indicador:indicador.codigo,
                    proyecto_id:indicador.proyecto_id
                }
                arrActividades.push(JSON.parse(JSON.stringify(actividad)));
                indicador.actividades = arrActividades;
            }else if(type=="metas"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == vue.intBpin})[0];
                const arrIndicadores = proyecto.indicadores_seleccionados;
                const indicador = arrIndicadores.filter(function(e){ return e.codigo == vue.strIndicador;})[0];
                const arrMetas = indicador.metas_seleccionadas;
                const validarDetalle = arrMetas.filter(function(e){ return e.codigo == data.codigo;});

                if(validarDetalle.length > 0){
                    Swal.fire("Atención!","Esta meta ya fue agregada, intente con otra.","warning");
                    return false;
                }

                arrMetas.push(JSON.parse(JSON.stringify(data)));
                indicador.metas_seleccionadas = arrMetas;
            }else if(type=="fuentes"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == vue.intBpin})[0];
                const arrIndicadores = proyecto.indicadores_seleccionados;
                const indicador = arrIndicadores.filter(function(e){return e.codigo == vue.strIndicador})[0];
                const arrMetas = indicador.metas_seleccionadas;
                const meta = arrMetas.filter(function(e){return e.codigo == vue.strMeta})[0];
                const arrFuentes = meta.fuentes_seleccionadas;

                if(data.medio_pago == ""){
                    Swal.fire("Atención!","Debe seleccionar el medio de pago.","warning");
                    return false;
                }

                const validarDetalle = arrFuentes.filter(function(e){ return e.codigo == data.codigo && e.medio_pago == data.medio_pago;});
                if(validarDetalle.length > 0){
                    Swal.fire("Atención!","Esta fuente ya fue agregada, intente con otra.","warning");
                    return false;
                }

                arrFuentes.push(JSON.parse(JSON.stringify(data)));
                meta.fuentes_seleccionadas = arrFuentes;
            }else if(type=="vigencias"){
                if(this.objVigenciaFutura.vigencia == ""){
                    Swal.fire("Atencion!","La vigencia es obligatoria","warning");
                    return false;
                }

                if(this.objVigenciaFutura.sector == ""){
                    Swal.fire("Atencion!","El sector es obligatorio","warning");
                    return false;
                }

                if(this.objVigenciaFutura.proyecto == ""){
                    Swal.fire("Atencion!","El proyecto es obligatorio","warning");
                    return false;
                }

                if(this.objVigenciaFutura.fuente == ""){
                    Swal.fire("Atencion!","La fuente es obligatoria","warning");
                    return false;
                }

                if(this.objVigenciaFutura.valor == ""){
                    Swal.fire("Atencion!","El valor es obligatorio","warning");
                    return false;
                }
                
                const obj = {
                    "valor":this.objVigenciaFutura.valor,
                    "valor_formato":this.objVigenciaFutura.valor_formato,
                    "fuente":this.objVigenciaFutura.fuente,
                    "proyecto":this.objVigenciaFutura.proyecto,
                    "sector":this.objVigenciaFutura.sector,
                    "vigencia":this.objVigenciaFutura.vigencia,
                }

                this.objVigenciaFutura.detalle.push(JSON.parse(JSON.stringify(obj)));

                this.objVigenciaFutura.valor = 0,
                this.objVigenciaFutura.valor_formato = "$0",
                this.objVigenciaFutura.fuente = "";
                this.objVigenciaFutura.proyecto = "";
                this.objVigenciaFutura.sector = "";
                this.objVigenciaFutura.vigencia = "";
            }

            this.updateTotalFuentes();
        },

        delItem:function(type="banco_proyectos",data){
            const vue = this;
            if(type=="banco_proyectos"){
                let index = this.arrDetalle.findIndex(function(e){ return e.id == data.id;});
                this.arrDetalle.splice(index,1);
            }else if(type=="indicadores"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == vue.intBpin;})[0];
                const arrIndicadores = proyecto.indicadores_seleccionados;
                const index = arrIndicadores.findIndex(function(e){return e.codigo == vue.strIndicador;});
                arrIndicadores.splice(index,1);
            }else if(type=="actividades"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == vue.intBpin;})[0];
                const arrIndicadores = proyecto.indicadores_seleccionados;
                const indicador = arrIndicadores.filter(function(e){return e.codigo == vue.strIndicador;})[0];
                const arrActividades = indicador.actividades;
                const index = arrActividades.findIndex(function(e){return e.descripcion == data.descripcion;});
                arrActividades.splice(index,1);
            }else if(type=="metas"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == vue.intBpin;})[0];
                const arrIndicadores = proyecto.indicadores_seleccionados;
                const indicador = arrIndicadores.filter(function(e){return e.codigo == vue.strIndicador;})[0];
                const arrMetas = indicador.metas_seleccionadas;
                const index = arrMetas.findIndex(function(e){return e.codigo == vue.strMeta;});
                arrMetas.splice(index,1);
            }else if(type=="fuentes"){
                const proyecto = this.arrDetalle.filter(function(e){return e.id == vue.intBpin})[0];
                const arrIndicadores = proyecto.indicadores_seleccionados;
                const indicador = arrIndicadores.filter(function(e){return e.codigo == vue.strIndicador})[0];
                const arrMetas = indicador.metas_seleccionadas;
                const meta = arrMetas.filter(function(e){return e.codigo == vue.strMeta})[0];
                const arrFuentes = meta.fuentes_seleccionadas;
                const index = arrFuentes.findIndex(function(e){return e.codigo == data.codigo && e.medio_pago == data.medio_pago;});
                arrFuentes.splice(index,1);
            }else if(type == "vigencias"){
                this.objVigenciaFutura.detalle.splice(data,1);
            }

            this.updateTotalFuentes();
        },

        updateTotalFuentes:function(){
            let total = 0;
            this.arrDetalle.forEach(function(det){
                const indicadores = det.indicadores_seleccionados;
                indicadores.forEach(indicador => {
                    const metas = indicador.metas_seleccionadas;
                    metas.forEach(meta => {
                        let totalFuente = 0; 
                        const fuentes = meta.fuentes_seleccionadas;
                        fuentes.forEach(fuente => {
                            totalFuente+=parseFloat(fuente.valor);
                            
                        });
                        meta.total_fuentes = totalFuente;  
                        total+=totalFuente;  
                    });
                });
            });
            return total;
        },

        view:function(id){
            window.location.href=base_url+'/planeacion/procesos/solicitud-proyecto/ver/'+id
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
                    const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/changeEstado",{method:"POST",body:formData});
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
            window.location.href=base_url+'/planeacion/procesos/solicitud-proyecto/ver/'+id;
        },

        formatInputNumber(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
            this.updateTotalFuentes();
        },

        showTab:function(tab){
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("active");
            tabsContent[tab-1].classList.add("active")
        },
    },
    computed:{
        filterProgramas: function(){
            const sector = this.strSector;
            if(this.arrProgramasFiltro.length > 0){
                
                const arrProgramas = this.arrProgramasFiltro.filter(function(e){
                    return e.sector == sector;
                });

                return arrProgramas;
            }else{
                return [];
            }
        },
        fechaVencimiento:function() {
            const fecha = new Date(this.strFecha);
            const diasVencimiento = 120;
            fecha.setDate(fecha.getDate() + diasVencimiento);
            const format = fecha.toISOString().split("T")[0];
            this.strFechaVencimiento = format;
            return format;
        },
        totalValor:function(){
            return formatNumber(this.updateTotalFuentes());
        },
    }
};
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.config.globalProperties.$formatCode = formatCode;
App.mount("#myapp");
