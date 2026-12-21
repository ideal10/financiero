import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber,openWindow } from "../../utils/generales.js";
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

/** What Ver can change and save. */
const editables = (vue) => ({
    fecha: vue.strFecha,
    tercero: vue.objTercero.codigo,
    causacion: vue.selectCausacion,
    medioPago: vue.selectMedioPago,
    concepto: vue.txtConcepto,
    detalle: vue.arrDetalle,
});

const app = {
    components:{
        "app-button":Button
    },

    data() {
        return {
            isLoading:false,
            isModalTercero:false,
            isModalLista:false,

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrData:[],

            //Filtros
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            strBuscar:"",
            strCodigo:"",
            strLiquidacion:"",
            strDocumento:"",

            //Variables
            strFecha:new Date().toISOString().split("T")[0],
            intConsecutivo:"",
            selectCausacion:"",
            selectMedioPago:"",
            selectSeccion:"01",
            tipoLiquidacion:"",
            contabilidad:"",
            isFuente: false,
            txtTotal:0,
            txtValor:"",
            txtValorSinFormato:"",
            txtRecaudoTransferencia:"",
            txtConcepto:"",
            txtStatus:"",
            arrIngresos:[],
            arrFuentes:[],
            arrDetalle:[],
            arrSecciones:[],
            errores:{},
            objTercero:{nombre:"",codigo:""},
            objIngreso:{nombre:"",codigo:""},
            objFuente:{nombre:"",codigo:""},
            tipoLista:"",
            /** 1 crear, 2 ver, 3 buscar. */
            intTipoPagina:0,
            /** Ver: the editable values as last loaded or saved. */
            strGuardado:"",
        }
    },

    async mounted() {
        const intPageVal = this.$refs.pageType.value;
        this.intTipoPagina = intPageVal;
        if(intPageVal == 1 || intPageVal == 2){
            protegerSalida(() => this.hayCambios);
        }
        this.tipoLiquidacion = this.$refs.tipoLiquidacion.value;
        this.contabilidad = this.$refs.contabilidad.value;
        if(intPageVal == 2){
            this.getDatos();
        }else if(intPageVal == 3){
            this.getSearch(1,"buscar");
        }else{
            this.getDatosIniciales();
        }
    },

    methods: {

        openModal:function(tipo=""){
            this.tipoLista = tipo;
            if(tipo == "ingreso"){
                this.arrData = this.arrIngresos
            }else if(tipo=="fuente"){

            }
            this.isModalLista = true;
        },

        getDatosIniciales:async function(){
            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Recaudos/Liquidaciones/getDatosIniciales");
            const objData = await response.json();
            this.arrSecciones = objData.secciones;
            this.arrIngresos = objData.ingresos;
            this.isLoading = false;
        },

        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();

            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("codigo",this.strCodigo);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",strBuscar);
            formData.append("liquidacion",this.strLiquidacion);
            formData.append("documento",this.strDocumento);
            formData.append("tipo_liquidacion",this.tipoLiquidacion);
            

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Recaudos/Liquidaciones/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;

            this.getBotones();
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        getDatos:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            formData.append("tipo_liquidacion",this.tipoLiquidacion);

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Recaudos/Liquidaciones/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status){
                const recibo = objData.data;
                this.txtRecaudoTransferencia = recibo.recaudo_transferencia;

                this.arrConsecutivos = objData.consecutivos;
                this.intConsecutivo = recibo.id_recaudo;
                this.objTercero = {codigo:recibo.tercero,nombre:recibo.nombre_tercero};
                this.strFecha = recibo.fecha;
                this.txtConcepto = recibo.concepto;
                this.txtStatus = recibo.estado;
                this.selectMedioPago = recibo.medio_pago == 1 ? 'CSF' : 'SSF';
                this.arrExportData = recibo;

                this.arrSecciones = objData.secciones;
                this.arrIngresos = objData.ingresos;

                const arrDet = recibo.det;
                this.arrDetalle = [];

                arrDet.forEach(e => {
                    this.arrDetalle.push({
                        ingreso:{
                            codigo:e.codigo_ingreso,
                            nombre:e.nombre_ingreso,
                        },
                        fuente:{
                            codigo:e.codigo_fuente,
                            nombre:e.nombre_fuente,
                            cuentapres:e.cuentapres,
                            cuenta_clasificadora:e.cuenta_clasificadora,
                            /* concepto:e.fuente.concepto */
                        },
                        seccion:{
                            codigo:e.codigo_seccion,
                            nombre:e.nombre_seccion
                        },
                        valor:e.valor
                    });
                });
                this.strGuardado = huella(editables(this));
            }else{
                if(this.tipoLiquidacion == "liquidacion_ingresos"){
                    window.location.href=base_url+'/tesoreria/liquidaciones/ingresos-internos/ver/'+objData.consecutivo;
                }else{
                    window.location.href=base_url+'/tesoreria/liquidaciones/transferencia/ver/'+objData.consecutivo;
                }
            }
        },

        save:async function(){
            const vue = this;
            Swal.fire({
                title:"¿Estás seguro de guardar?",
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

                    formData.append("detalle",JSON.stringify(vue.arrDetalle));
                    formData.append("fecha",vue.strFecha);
                    formData.append("concepto",vue.txtConcepto);
                    formData.append("total",vue.totalValor);
                    formData.append("causacion",vue.selectCausacion);
                    formData.append("tercero",vue.objTercero.codigo);
                    formData.append("tercero_nombre",vue.objTercero.nombre);
                    formData.append("consecutivo",vue.intConsecutivo);
                    formData.append("mediopago", vue.selectMedioPago)
                    formData.append("tipo_liquidacion",vue.tipoLiquidacion);
                    
                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Recaudos/Liquidaciones/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        vue.strGuardado = huella(editables(vue));
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            permitirSalida();
                            setTimeout(function(){
                                if(vue.tipoLiquidacion=="liquidacion_ingresos"){
                                    window.location.href=base_url+'/tesoreria/liquidaciones/ingresos-internos/ver/'+objData.id
                                }else{
                                    window.location.href=base_url+'/tesoreria/liquidaciones/transferencia/ver/'+objData.id
                                }
                                
                            },1500);
                        }
                    }else{
                        vue.errores = objData.errores;
                        vue.isLoading = false;
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        reflejar:async function(id){
            const vue = this;
            const formData = new FormData();
            formData.append("id",id);
            formData.append("tipo_liquidacion",vue.tipoLiquidacion);

            Swal.fire({
                title:"¿Estás segur@ de reflejar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, reflejar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Recaudos/Liquidaciones/reflejar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                    }else{
                        vue.errores = objData.errores;
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        view:function(id,tipo=""){
            if(tipo=="liquidacion_ingresos"){
                if(this.contabilidad == 1){
                    window.location.href = base_url+"/contabilidad/herramientas/liquidacion-ingresos-internos/ver/"+id;
                }else{
                    window.location.href=base_url+'/tesoreria/liquidaciones/ingresos-internos/ver/'+id
                }
            }else if(tipo=="ingresos"){
                if(this.contabilidad == 1){
                    window.open(base_url+"/contabilidad/herramientas/comprobante-ingresos-internos/ver/"+id, '_blank');
                }else{
                    window.open(base_url+"/tesoreria/recaudos/ingresos-internos/ver/"+id, '_blank');
                }
            }else if(tipo=="liquidacion_transferencia"){
                if(this.contabilidad == 1){
                    window.location.href = base_url+"/contabilidad/herramientas/liquidacion-transferencia/ver/"+id;
                }else{
                    window.location.href=base_url+'/tesoreria/liquidaciones/transferencia/ver/'+id
                }
            }else if(tipo=="transferencia"){
                if(this.contabilidad == 1){
                    window.open(base_url+"/contabilidad/herramientas/comprobante-transferencia/ver/"+id, '_blank');
                }else{
                    window.open(base_url+"/tesoreria/recaudos/transferencia/ver/"+id, '_blank');
                }
            }
        },

        anular:async function(id){
            const vue = this;
            // Annulling reloads the form in place, so the edits not saved would be lost.
            if(!(await confirmarDescartar(this.hayCambios))){
                return;
            }
            Swal.fire({
                title:"¿Estás seguro de anular?",
                text:"",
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
                    formData.append("tipo_liquidacion",vue.tipoLiquidacion);

                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Recaudos/Liquidaciones/delDatos",{method:"POST",body:formData});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        if(vue.$refs.pageType.value == 2){
                            vue.getDatos();
                        }else{
                            vue.getSearch(vue.intPagina,"buscar");
                        }
                        Swal.fire("Anulado!",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });

        },

        del:function(index){
            this.arrDetalle.splice(index,1);
        },

        add:function(){
            const vue = this;

            if(this.txtValorSinFormato <= 0 || this.txtValorSinFormato ==""){
                Swal.fire("Atención!","Debe agregar un valor mayor a cero.","warning");
                return false;
            }
            if(this.objIngreso.codigo == ""){
                Swal.fire("Atención!","Debe asignar el código de ingreso","warning");
                return false;
            }
            if(this.objIngreso.fuentes.length > 0 && this.objFuente.codigo ==""){
                Swal.fire("Atención!","Debe seleccionar la fuente","warning");
                return false;
            }

            if(this.arrDetalle.length>0){
                let arr = [];
                if(this.objIngreso.tipo == "C" || (vue.objIngreso.fuentes.length == 0 && vue.objIngreso.tipo == "S")){
                    arr = vue.arrDetalle.filter(function(e){return e.ingreso.codigo == vue.objIngreso.codigo && e.seccion.codigo == vue.selectSeccion});
                }else if (vue.objIngreso.tipo == "S" && vue.objIngreso.fuentes.length > 0 && vue.objFuente.codigo != "") {
                    arr = vue.arrDetalle.filter(function(e){
                        return e.ingreso.codigo == vue.objIngreso.codigo && e.seccion.codigo == vue.selectSeccion && e.fuente.codigo == vue.objFuente.codigo
                    });
                }
                if(arr.length <= 0){
                    if(this.objIngreso.tipo == "C"){
                        let fuentes = this.objIngreso.fuentes
                        fuentes.forEach(e => {
                            let calculo = ((parseFloat(e.porcentaje)/100) * this.txtValorSinFormato).toFixed(2);
                            this.arrDetalle.push({
                                ingreso:JSON.parse(JSON.stringify(this.objIngreso)),
                                fuente:e.codigo !=null ? JSON.parse(JSON.stringify( e )) : {codigo:"",nombre:""},
                                seccion:vue.arrSecciones.filter(sec=>e.seccion == sec.codigo)[0],
                                valor:calculo
                            })
                        });
                    }else{
                        this.arrDetalle.push({
                            ingreso:JSON.parse(JSON.stringify(vue.objIngreso)),
                            fuente:this.objFuente.codigo != null ? JSON.parse(JSON.stringify( this.objFuente)) : {codigo:"",nombre:""},
                            seccion:vue.arrSecciones.filter(sec=>vue.selectSeccion == sec.codigo)[0],
                            valor:vue.txtValorSinFormato
                        })
                    }
                }else{
                    Swal.fire("Atención!","Este detalle ya fue agregado, pruebe con otro.","warning");
                    return false;
                }
            }else{
                if(this.objIngreso.tipo == "C"){
                    let fuentes = this.objIngreso.fuentes
                    if(fuentes.length > 0){
                        fuentes.forEach(e => {
                            let calculo = ((parseFloat(e.porcentaje)/100) * this.txtValorSinFormato).toFixed(2);
                            this.arrDetalle.push({
                                ingreso:JSON.parse(JSON.stringify(this.objIngreso)),
                                fuente:e.codigo !=null ? JSON.parse(JSON.stringify(e)) : {nombre:"",codigo:""},
                                seccion:vue.arrSecciones.filter(sec=>e.seccion == sec.codigo)[0],
                                valor:calculo
                            })
                        });
                    }else{
                        this.arrDetalle.push({
                            ingreso:JSON.parse(JSON.stringify(this.objIngreso)),
                            fuente:{codigo:"",nombre:""},
                            seccion:vue.arrSecciones.filter(sec=>vue.selectSeccion == sec.codigo)[0],
                            valor:vue.txtValorSinFormato
                        })
                    }
                }else{
                    this.arrDetalle.push({
                        ingreso:JSON.parse(JSON.stringify(this.objIngreso)),
                        fuente:this.objFuente.codigo != null ? JSON.parse(JSON.stringify( this.objFuente)) : {codigo:"",nombre:""},
                        seccion:vue.arrSecciones.filter(sec=>vue.selectSeccion == sec.codigo)[0],
                        valor:vue.txtValorSinFormato
                    })
                }
            }
            vue.txtValor = "";
            vue.txtValorSinFormato = "";
        },

        selectItem:function ({...data},type=""){
            if(type=="tercero"){
                this.objTercero = data;
                this.isModalTercero = false;
            }else if(type=="lista"){
                if(this.tipoLista == "ingreso"){
                    if(!data.is_status){
                        Swal.fire("Atención!","Este código no está parametrizado, pruebe con otro.","warning");
                        return false;
                    }
                    this.objIngreso = data;
                    if(data.fuentes.length > 0){
                        this.arrData = data.fuentes;
                        if(data.fuentes.length === 1)this.objFuente = data.fuentes[0];
                        this.isFuente = true;
                    }

                }else{
                    this.objFuente = data;
                }
                this.isModalLista = false;
            }
        },

        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(cleanFormatNumber(this[conFormato]));
            this[sinFormato] = cleanFormatNumber(this[conFormato]);
        },

        nextItem:async function(type){
            let vueContext = this;
            if(!(await confirmarDescartar(this.hayCambios))){
                this.intConsecutivo = this.arrExportData?.id_recaudo;
                return;
            }
            permitirSalida();
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && vueContext.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && vueContext.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }

            if(this.contabilidad == 1){
                window.location.href = base_url+"/contabilidad/herramientas/comprobante-ingresos-internos/ver/"+id;
            }else{
                window.location.href = base_url+"/tesoreria/recaudos/ingresos-internos/ver/"+id;
            }

            if(this.tipoLiquidacion == "liquidacion_ingresos"){
                if(this.contabilidad == 1){
                    window.location.href = base_url+"/contabilidad/herramientas/liquidacion-ingresos-internos/ver/"+id;
                }else{
                    window.location.href=base_url+'/tesoreria/liquidaciones/ingresos-internos/ver/'+id
                }
                
            }else{
                if(this.contabilidad == 1){
                    window.location.href = base_url+"/contabilidad/herramientas/liquidacion-transferencia/ver/"+id;
                }else{
                    window.location.href=base_url+'/tesoreria/liquidaciones/transferencia/ver/'+id;
                }
            }
           
        },

        pdf:function(id){
            window.open(
                base_url+"/tesoreria/liquidaciones/ingresos-internos/pdf/"+
                id+
                "/"+
                this.tipoLiquidacion, 
                '_blank'
            )
        },
        
        async exportData(type) {
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/Tesoreria/Recaudos/Liquidaciones/excelExportar"
            }else if(type=="pdf"){
                // urlExport = base_url+"/ServiciosPublicos/Procesos/Usuarios/pdfBuscar"
            }

            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            const data = {
                "fecha_inicial" : this.strFechaInicial,
                "fecha_final" : this.strFechaFinal,
                "info_reporte" : this.listadoReporte
            }
            
            addField("data", JSON.stringify(data));

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }
    },
    computed:{
        /** Crear: something chosen or typed that leaving would lose. Ver: the values differ from what is saved (only while active, the only state that saves). */
        hayCambios:function(){
            if(this.intTipoPagina == 1){
                return this.objTercero.codigo !== "" || this.selectCausacion !== "" || this.selectMedioPago !== "" || this.txtConcepto.trim() !== "" || this.objIngreso.codigo !== "" || this.txtValor.trim() !== "" || this.arrDetalle.length > 0;
            }
            if(this.intTipoPagina == 2){
                return this.txtStatus == "S" && this.strGuardado !== "" && huella(editables(this)) !== this.strGuardado;
            }
            return false;
        },
        totalValor:function(){
            let total = 0;
            this.arrDetalle.forEach(e => {
                total+= parseFloat(e.valor);
            });
            return total;
        }
    }
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
