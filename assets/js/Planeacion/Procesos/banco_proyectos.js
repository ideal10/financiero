import Button from "../../Components/button.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../Components/multiselect/multiselect.js";
import { formatNumber } from "../../utils/generales.js";
import { formularioPlaneacion } from "./formulario_comun.js";
import { enMiles, parseNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
/** De qué se compone el valor vigente de una fuente (RecursosBanco::COLUMNAS); los traslados son el crédito y el contracrédito. */
const PARTES = [
    {campo:"inicial",nombre:"Inicial",signo:1},
    {campo:"adicion",nombre:"Adición",signo:1},
    {campo:"reduccion",nombre:"Reducción",signo:-1},
    {campo:"credito",nombre:"Traslado crédito",signo:1},
    {campo:"contracredito",nombre:"Traslado contracrédito",signo:-1},
];
const alCentavo = valor => Math.round((Number(valor) || 0) * 100) / 100;
const enTexto = valor => Number(valor) > 0 ? Number(valor).toLocaleString("en-US",{maximumFractionDigits:2}) : "";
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
            isModalFuente:false,
            isModalSectores:false,
            isModalProgramas:false,
            isModalTercero:false,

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
            strFechaActualizacion:"",
            strEstadoProyecto:"",
            strEstado:"S",
            strTipoEstado:"",
            intConsecutivo:"",
            intPlan:"",
            intLinea:"",
            intDependencia:"",
            intSeccion:"",
            intIndex:"",
            intIndexMeta:"",
            intIndexFuente:-1,
            intResponsable:"",
            isInscrito:false,

            errores:[],
            arrConsecutivos:[],
            arrPlanes:[],
            arrIndicadores:[],
            arrSecciones:[],
            arrDependencias:[],
            arrRubros:[],
            arrAreas:[],
            arrCuatrenio:[],
            arrPartes:PARTES,
            arrModificaciones:[],
            /** Lo que había al abrir: el servidor rechaza guardar encima de otro cambio. */
            strHuella:"",

            objFuente:{},
            objSector:{codigo:"",nombre:"",plan:""},
            objPrograma:{codigo:"",nombre:"",codigo_subprograma:"",nombre_subprograma:""},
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
                    const clavesVistas = new Set();
                    for (const rubro of vueObj.arrRubros) {
                        const clave = `${rubro.indicador}|${rubro.codigo_meta}|${rubro.vigencia}|${rubro.codigo}|${rubro.medio_pago}`;
                        if (clavesVistas.has(clave)) {
                            Swal.fire(
                                "Fuente duplicada",
                                `La fuente ${rubro.codigo} (${rubro.medio_pago}) ya está repetida en el indicador ${rubro.indicador}, meta ${rubro.codigo_meta}, periodo ${rubro.vigencia}. Revise antes de guardar.`,
                                "warning"
                            );
                            return;
                        }
                        clavesVistas.add(clave);
                    }
                    let obj = {
                        "consecutivo":vueObj.intConsecutivo,
                        "plan":vueObj.intPlan || vueObj.objSector.pdt_id,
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
                        "huella":vueObj.strHuella,
                        "indicadores":vueObj.arrIndicadores,
                        "inscrito":vueObj.isInscrito == true ? 1 : 0,
                        "responsable":vueObj.intResponsable,
                    }
                    const formData = new FormData();
                    formData.append("data",JSON.stringify(obj));

                    vueObj.isLoading = true;
                    try {
                        const response = await fetch(base_url+"/Planeacion/Procesos/BancoProyectos/guardar",{method:"POST",body:formData});
                        const objData = await response.json();
                        vueObj.isLoading = false;

                        if(objData.status){
                            vueObj.errores = [];
                            vueObj.strHuella = objData.huella || "";
                            vueObj.marcarGuardado();
                            Swal.fire("Guardado",objData.msg,"success");
                            if(objData.id && vueObj.intConsecutivo == 0){
                                setTimeout(function(){
                                    vueObj.permitirSalida();window.location.href=base_url+'/planeacion/procesos/banco-proyectos/ver/'+objData.id;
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
            const response = await fetch(base_url+"/Planeacion/Procesos/BancoProyectos/getDatosIniciales");
            const objData = await response.json();
            this.arrPlanes = objData.planes || [];
            this.arrSecciones = objData.secciones;
            this.arrAreas = objData.areas;
            if(this.arrPlanes.length === 1){
                this.intPlan = this.arrPlanes[0].id;
            }
            this.marcarGuardado();
        },

        changePlan:function(){
            this.objSector = {codigo:"",nombre:"",plan:"",pdt_id:this.intPlan};
            this.objPrograma = {codigo:"",nombre:"",codigo_subprograma:"",nombre_subprograma:""};
            this.arrIndicadores = [];
            this.arrRubros = [];
            this.arrCuatrenio = [];
        },

        changeSeccion:async function(){
            this.arrDependencias = null; // mientras llegan
            if(this.intSeccion != ""){
                const formData = new FormData();
                const fechaBase = (this.intConsecutivo != "" && this.strFechaActualizacion && this.strFechaActualizacion !== "0000-00-00")
                    ? this.strFechaActualizacion
                    : this.strFechaRegistro;
                const vigencia = fechaBase ? fechaBase.split("-")[0] : new Date().getFullYear();

                formData.append("seccion",this.intSeccion);
                formData.append("vigencia",vigencia);

                const response = await fetch(base_url+"/Planeacion/Procesos/BancoProyectos/getDependencias",{method:"POST",body:formData});
                const objData = await response.json();
                this.arrDependencias = objData;
            }
        },

        changeEstadoProyecto:function(valor){
            this.strEstadoProyecto = valor;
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

        setRubros:function(){
            this.arrRubros = [];
            const vue = this;
            for (let i = 0; i < this.arrIndicadores.length; i++) {
                const indicador = this.arrIndicadores[i];
                const metas = indicador.metas;

                metas.forEach(meta => {
                    const fuentes = meta.fuentes;
                    let totalFuente = 0;
                    fuentes.forEach(fuente => {
                        totalFuente += parseFloat(fuente.valor);
                        fuente.codigo_indicador = indicador.codigo;
                        fuente.nombre_indicador = indicador.nombre;
                        fuente.codigo_meta = meta.codigo;
                        fuente.nombre_meta = meta.nombre;
                        fuente.codigo_producto = indicador.producto.codigo;
                        fuente.nombre_producto = indicador.producto.nombre;
                        vue.arrRubros.push(fuente);
                    });
                    meta.valor_total = totalFuente;
                });

            }
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            if (this.currentController) {
                this.currentController.abort();
            }
            this.currentController = new AbortController();
            const { signal } = this.currentController;


            if((tipoBusqueda == "sectores" || tipoBusqueda == "programas") && !this.intPlan){
                this.isModalSectores = false;
                this.isModalProgramas = false;
                Swal.fire("Atención!","Debe seleccionar el plan de desarrollo territorial","warning");
                return false;
            }

            if(tipoBusqueda == "programas" && this.objSector.codigo == ""){
                this.isModalProgramas = false;
                Swal.fire("Atención!","Debe seleccionar un sector","warning");
                return false;
            }

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("codigo",this.strCodigo);
            formData.append("plan",this.intPlan);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_busqueda",tipoBusqueda);
            formData.append("sector",this.objSector.codigo);
            formData.append("buscar_sector",this.strSector);
            formData.append("buscar_programa",this.strPrograma);
            formData.append("buscar_subprograma",this.strSubprograma);

            this.isLoading = true;
            try {
                const response = await fetch(base_url+"/Planeacion/Procesos/BancoProyectos/getBuscar",{method:"POST",body:formData,signal});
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
            const response = await fetch(base_url+"/Planeacion/Procesos/BancoProyectos/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                const data = objData.data;
                this.intConsecutivo = codigo;
                this.intPlan = data.plan;
                this.arrPlanes = objData.planes || [];
                this.isInscrito = data.inscrito == 1 ? true : false;
                this.intSeccion = data.seccion; 
                this.intDependencia = data.dependencia;
                this.intResponsable = data.responsable;
                this.strBpin = data.bpin;
                this.strObjeto = data.objeto;
                this.strFechaRegistro = data.fecha_registro;
                this.strFechaActualizacion = data.fecha_actualizacion;
                this.strEstadoProyecto = data.estado_proyecto;
                this.strEstado = data.estado;
                this.arrSecciones = objData.secciones;
                this.arrDependencias = objData.dependencias;
                this.arrIndicadores = data.indicadores;
                this.arrModificaciones = objData.modificaciones;
                this.strHuella = objData.huella;
                this.arrConsecutivos = objData.consecutivos;
                this.arrCuatrenio = data.cuatrenio;
                this.arrAreas = objData.areas;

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
                this.prepararValores();
                this.setRubros();
                const conRecursos = this.arrIndicadores.filter(e => this.totalIndicador(e) > 0);
                this.arrAbiertos = (conRecursos.length > 0 ? conRecursos : this.arrIndicadores).slice(0,1).map(e => e.codigo);
                this.marcarGuardado();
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
                formData.append("plan",this.intPlan);
                const response = await fetch(base_url+"/Planeacion/Procesos/BancoProyectos/getIndicadores",{method:"POST",body:formData});
                const objData = await response.json();
                this.arrIndicadores = objData.indicadores;
                this.arrCuatrenio = objData.cuatrenio;
                this.prepararValores();
                this.arrAbiertos = this.arrIndicadores.slice(0,1).map(e => e.codigo);
                this.arrRubros = [];
                
            }else if(type=="fuente"){
                if(this.intIndexFuente >= 0){
                    const indicadorActual = this.arrIndicadores[this.intIndex];
                    const metaActual = indicadorActual.metas[this.intIndexMeta];
                    const fuenteEditada = metaActual.fuentes[this.intIndexFuente];
                    const medioPagoActual = fuenteEditada.medio_pago || "CSF";
                    const vigenciaActual = fuenteEditada.vigencia;

                    const duplicada = metaActual.fuentes.some((e, idx) =>
                        idx !== this.intIndexFuente &&
                        e.codigo == data.codigo &&
                        e.medio_pago == medioPagoActual &&
                        e.vigencia == vigenciaActual
                    );

                    if (duplicada) {
                        Swal.fire(
                            "Atención!",
                            `La fuente con el código ${data.codigo} (${medioPagoActual}) para la meta ${metaActual.codigo} del indicador ${indicadorActual.codigo} en el periodo ${vigenciaActual} ya está agregada, intente con otra.`,
                            "warning"
                        );
                        this.intIndexFuente = -1;
                        this.isModalFuente = false;
                        return false;
                    }

                    fuenteEditada.codigo = data.codigo;
                    fuenteEditada.medio_pago = medioPagoActual;
                    fuenteEditada.nombre = data.nombre;
                    this.intIndexFuente = -1;
                    this.setRubros();
                }else{
                    this.arrIndicadores[this.intIndex].metas[this.intIndexMeta].fuente.codigo = data.codigo;
                    if (!this.arrIndicadores[this.intIndex].metas[this.intIndexMeta].fuente.medio_pago) {
                        this.arrIndicadores[this.intIndex].metas[this.intIndexMeta].fuente.medio_pago = "CSF";
                    }
                    this.arrIndicadores[this.intIndex].metas[this.intIndexMeta].fuente.nombre = data.nombre;
                }
                
                this.isModalFuente = false;
            }
        },

        changeStatus:function(id){
            this.anularRegistro("BancoProyectos",id,"¿Está seguro de anular el proyecto?","No se puede reactivar: habrá que crearlo de nuevo.");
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

        addItem:function(type="",data={}){
            if(type=="fuente"){
                let total = 0;
                let index = this.arrIndicadores.findIndex(function(e){return e.codigo == data.indicador;});
                let indicador = this.arrIndicadores[index];
                let indexMeta = indicador.metas.findIndex(function(e){return e.codigo == data.codigo;});
                let meta = indicador.metas[indexMeta];
                let vigencia = data.vigencia;
                let fuente = meta.fuente;
                let fuentes = meta.fuentes;
                
                if(fuente.codigo == ""){
                    Swal.fire("Atención!","Debe seleccionar una fuente","warning");
                    return false;
                }

                if(fuente.medio_pago == ""){
                    Swal.fire("Atención!","Debe seleccionar el medio de pago","warning");
                    return false;
                }
    
                let flag = fuentes.filter(function(e){
                    return e.codigo == fuente.codigo && 
                    e.medio_pago == fuente.medio_pago && 
                    e.vigencia == vigencia }).length > 0;
                    
                if(flag){
                    Swal.fire(
                        "Atención!",
                        `La fuente con el código ${fuente.codigo} para la meta ${meta.codigo} del indicador ${indicador.codigo}
                        para el periodo ${vigencia}, ya está agregada, intente con otra.`
                        ,"warning"
                    );
                    return false;
                }
    
                if(fuente.valor < 0 ){
                    Swal.fire("Atención!","La cantidad no puede ser menor a 0","warning");
                    return false;
                }
    
                const agregada = {codigo:fuente.codigo,nombre:fuente.nombre,medio_pago:fuente.medio_pago,indicador:indicador.codigo,meta:meta.codigo,vigencia,valor:Number(fuente.valor) || 0};
                PARTES.forEach(({campo}) => { agregada[campo] = campo === "inicial" ? agregada.valor : 0; });
                agregada.textos = this.textosDe(agregada);
                fuentes.push(agregada);
                fuentes.forEach(e => { total+= parseFloat(e.valor); });
    
                this.arrIndicadores[index].metas[indexMeta].fuentes = fuentes;
                this.arrIndicadores[index].metas[indexMeta].valor_total = total;
                this.setRubros();

            }else{
                let index = this.arrIndicadores.findIndex(function(e){return e.codigo == data.codigo;});
                let indicador = this.arrIndicadores[index];
                let actividad = indicador.actividad;
                let actividades = indicador.actividades;

                if(actividad == ""){
                    Swal.fire("Atención!","Debe describir la actividad","warning");
                    return false;
                }
                const objActividad = {descripcion:actividad,indicador:indicador.codigo};
                actividades.push(JSON.parse(JSON.stringify(objActividad)));
                this.arrIndicadores[index].actividades = actividades;
                this.arrIndicadores[index].actividad = "";
            }
        },

        delItem:function(type="",data){
            if(type=="fuente"){
                let total =0;
                let index = this.arrIndicadores.findIndex(function(e){return e.codigo == data.indicador;});
                let indicador = this.arrIndicadores[index];
                let indexMeta = indicador.metas.findIndex(function(e){return e.codigo == data.meta;});
                let meta = indicador.metas[indexMeta];
                let fuentes = meta.fuentes;

                let indexFuente = fuentes.findIndex(function(e){
                    return e.codigo == data.codigo && e.medio_pago == data.medio_pago && e.vigencia == data.vigencia;
                });

                if (indexFuente >= 0) {
                    fuentes.splice(indexFuente, 1);
                }
                fuentes.forEach(e => { total+= parseFloat(e.valor) || 0; });

                this.arrIndicadores[index].metas[indexMeta].fuentes = fuentes;
                this.arrIndicadores[index].metas[indexMeta].valor_total = total;
                this.setRubros();
            }else{
                let index = this.arrIndicadores.findIndex(function(e){return e.codigo == data.indicador;});
                let indicador = this.arrIndicadores[index];
                let actividades = indicador.actividades;
                let indexActividad = actividades.findIndex(function(e){return e.descripcion == data.descripcion;});

                if (indexActividad >= 0) {
                    actividades.splice(indexActividad, 1);
                }
                this.arrIndicadores[index].actividades = actividades;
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
        },

        /** El valor con comas de miles mientras se escribe; el número va en valor. */
        escribirInicial:function(fuente,evento){
            fuente.valor_formato = enMiles(evento);
            fuente.valor = parseNumber(fuente.valor_formato);
        },

        /** Igual, en una parte del valor de una fuente ya agregada. */
        escribirParte:function(fuente,campo,evento){
            fuente.textos[campo] = enMiles(evento);
            fuente[campo] = parseNumber(fuente.textos[campo]);
            fuente.valor = alCentavo(PARTES.reduce((total,parte) => total + parte.signo * fuente[parte.campo],0));
            this.setRubros();
        },

        textosDe:function(fuente){
            return Object.fromEntries(PARTES.map(({campo}) => [campo,enTexto(fuente[campo])]));
        },

        nombreParte:function(campo){
            return PARTES.find(parte => parte.campo === campo).nombre;
        },

        /** Solo las que tiene, para consulta. */
        textoPartes:function(fuente){
            return PARTES.filter(({campo}) => campo === "inicial" || fuente[campo] > 0).map(({campo,nombre}) => `${nombre}: ${this.dinero(fuente[campo])}`).join(" · ");
        },

        /** Los rubros de Modificación al proyecto que mueven la fuente. */
        modificacionesDe:function(fuente){
            const igual = (uno,otro) => String(uno).trim() === String(otro).trim();
            return this.arrModificaciones.filter(e => ["indicador","meta","medio_pago","vigencia"].every(campo => igual(e[campo],fuente[campo])) && igual(e.fuente,fuente.codigo));
        },

        totalParte:function(campo){
            return this.arrRubros.reduce((total,rubro) => total + (Number(rubro[campo]) || 0),0);
        },

        /** Los valores que llegan del servidor, con el formato en que se escriben. */
        prepararValores:function(){
            this.arrIndicadores.forEach(indicador => indicador.metas.forEach(meta => {
                meta.fuente.valor_formato = enTexto(meta.fuente.valor);
                meta.fuentes.forEach(fuente => {
                    PARTES.forEach(({campo}) => { fuente[campo] = Number(fuente[campo]) || 0; });
                    fuente.textos = this.textosDe(fuente);
                });
            }));
        },

        totalIndicador:function(indicador){
            return indicador.metas.reduce((total,meta) => total + (Number(meta.valor_total) || 0),0);
        },

        /** Al centavo: las sumas llegan con decimales de más. */
        dinero:function(valor){
            return formatNumber(Math.round((Number(valor) || 0) * 100) / 100);
        },

        /** Abre un buscador sin el texto que quedó del anterior. */
        abrirCatalogo:function(tipo,modal){
            this.strBuscar = "";
            this.arrData = [];
            this[modal] = true;
            this.getSearch(1,tipo);
        },

        abrirFuentes:function(indicador,meta,fuente = -1){
            this.intIndex = indicador;
            this.intIndexMeta = meta;
            this.intIndexFuente = fuente;
            this.abrirCatalogo("fuentes","isModalFuente");
        },
    },
    computed:{
        formulario:function(){
            return [String(this.intPlan),this.objSector.codigo,this.objPrograma.codigo,this.strBpin,this.strObjeto,this.strFechaRegistro,
                String(this.intSeccion),String(this.intDependencia),String(this.intResponsable),this.strEstadoProyecto,
                this.arrIndicadores.map(e => [e.codigo,e.actividad,e.actividades.map(a => a.descripcion),
                    e.metas.map(m => m.fuentes.map(f => [f.codigo,f.medio_pago,String(f.vigencia),...PARTES.map(({campo}) => Number(f[campo]))]))])];
        },
        requisitos:function(){
            return [
                {nombre:"Nombre del proyecto",listo:this.strObjeto.trim() != ""},
                {nombre:"Código BPIN de 13 caracteres o más",listo:this.strBpin.trim().length >= 13},
                {nombre:"Responsable",listo:!!this.intResponsable},
                {nombre:"Plan, sector y programa",listo:!!this.intPlan && !!this.objSector.codigo && !!this.objPrograma.codigo},
                {nombre:"Sección y dependencia",listo:!!this.intSeccion && !!this.intDependencia},
                {nombre:"Estado del proyecto",listo:this.strEstadoProyecto != ""},
                {nombre:"Al menos una fuente en una meta",listo:this.arrRubros.length > 0},
                {nombre:"Ninguna fuente con valor negativo",listo:!this.arrRubros.some(rubro => rubro.valor < 0)},
            ];
        },
        /** Lo escrito en las líneas de agregar que no está en la lista. */
        pendiente:function(){
            const textos = [];
            this.arrIndicadores.forEach(indicador => {
                if(indicador.actividad.trim() != ""){
                    textos.push(`la actividad «${indicador.actividad}»`);
                }
                indicador.metas.forEach(meta => {
                    const agregada = meta.fuentes.some(e => e.codigo == meta.fuente.codigo && e.medio_pago == meta.fuente.medio_pago && e.vigencia == meta.vigencia);
                    if(meta.fuente.codigo != "" && !agregada){
                        textos.push(`la fuente ${meta.fuente.codigo} de la meta ${meta.codigo}`);
                    }
                });
            });
            return textos.length > 0 ? `No ha agregado y no se guardará: ${textos.join(", ")}.` : "";
        },
        nombrePlan:function(){
            const plan = this.arrPlanes.find(e => e.id == this.intPlan);
            return plan ? plan.nombre+" ("+plan.periodo+")" : "";
        },
        /** El año del que salen las dependencias: el de la última actualización o el del registro. */
        intVigenciaDependencias:function(){
            const fecha = this.intConsecutivo != "" && this.strFechaActualizacion && this.strFechaActualizacion !== "0000-00-00" ? this.strFechaActualizacion : this.strFechaRegistro;
            return (fecha || "").split("-")[0];
        },
        /** Por qué la dependencia no aparece en la lista; "" si está bien. */
        avisoDependencia:function(){
            if(!this.intSeccion || this.arrDependencias === null){
                return "";
            }
            if(this.arrDependencias.length === 0){
                return `La sección ${this.intSeccion} no tiene dependencias en ${this.intVigenciaDependencias}. Créelas en Parametrización > Presupuesto > Dependencias.`;
            }
            return this.intDependencia && !this.arrDependencias.some(e => e.codigo == this.intDependencia)
                ? `La dependencia guardada (${this.intDependencia}) no existe en la sección ${this.intSeccion} para ${this.intVigenciaDependencias}. Elija otra o créela para ese año.`
                : "";
        },
        totalValor:function(){
            let total = 0;
            this.arrRubros.forEach(e => {
                total += parseFloat(e.valor) || 0;
            });
            return total;
        },
    }
};
const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
