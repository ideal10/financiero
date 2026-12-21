import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber,openWindow } from "../../utils/generales.js";
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

/** What Ver can change and save: the date and where the money was collected. */
const editables = (objForm) => ({ fecha: objForm.fecha, forma: objForm.forma, cuenta: objForm.banco?.cuenta_banco });

const app = {
    components:{
        "app-button":Button
    },

    data() {
        return {
            isLoading:false,
            isModalCuentasBancarias:false,
            isModalLiquidaciones:false,
            isModalMediosPago:false,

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

            /** The filters of the last search, which the Excel repeats on the server. */
            objBuscado:null,

            //Variables
            intConsecutivo:"",
            tipoRecaudo:"",
            contabilidad:"",
            errores:{},
            /** 1 crear, 2 ver, 3 buscar. */
            intTipoPagina:0,
            /** Ver: the editable values as last loaded or saved. */
            strGuardado:"",
            objForm: {
                consecutivo: "",
                fecha: new Date().toISOString().split("T")[0],
                forma: "banco",
                banco: { cuenta_banco: "", nombre: "" },
                tercero: { cedulanit: "", nombre: "" },
                concepto: "",
                estado:"",
                caja:{
                    nombre:"",
                    cuenta:"",
                },
                liquidacion:{
                    codigo:"",
                    valortotal:0,
                    nombre:"",
                    concepto:"",
                    medio_pago:1,
                    detalle:[],
                    presupuesto:[]
                }
            },
        }
    },

    computed: {
        /** Crear: something chosen that leaving would lose. Ver: the date or the account differ from what is saved (only while active, the only state that saves). */
        hayCambios() {
            if (this.intTipoPagina == 1) {
                return this.objForm.liquidacion.codigo !== "" || this.objForm.forma !== "banco" || (this.objForm.banco?.cuenta_banco ?? "") !== "";
            }
            if (this.intTipoPagina == 2) {
                return this.objForm.estado == "S" && this.strGuardado !== "" && huella(editables(this.objForm)) !== this.strGuardado;
            }
            return false;
        },
    },

    async mounted() {
        const intPageVal = this.$refs.pageType.value;
        this.intTipoPagina = intPageVal;
        if(intPageVal == 1 || intPageVal == 2){
            protegerSalida(() => this.hayCambios);
        }
        this.tipoRecaudo = this.$refs.tipoRecaudo.value;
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

        getDatosIniciales:async function(){
            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Recaudos/Recaudos/getDatosIniciales");
            const objData = await response.json();
            this.objForm.caja = objData;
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
            formData.append("tipo_recaudo",this.tipoRecaudo);

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Recaudos/Recaudos/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            if(tipoBusqueda == "buscar"){
                this.objBuscado = {
                    fecha_inicial:this.strFechaInicial,
                    fecha_final:this.strFechaFinal,
                    buscar:strBuscar,
                    codigo:this.strCodigo,
                    liquidacion:this.strLiquidacion,
                    documento:this.strDocumento,
                };
            }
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

        selectItem: function (data, type = "") {
            if (type == "liquidaciones") {
                data["presupuesto"] = [];
                this.objForm.liquidacion = data;
                this.isModalLiquidaciones = false;
            } else if (type == "bancos"  || type == "medios_pago") {
                this.objForm.banco = data;
                this.isModalCuentasBancarias = false;
            }
        },

        getDatos:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            formData.append("tipo_recaudo",this.tipoRecaudo);

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Recaudos/Recaudos/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status){
                const data = objData.data;
                this.objForm = data;
                this.intConsecutivo = data.consecutivo;
                this.arrConsecutivos =  objData.consecutivos;
                this.strGuardado = huella(editables(this.objForm));
            }else{
                if(this.tipoRecaudo == "ingresos"){
                    window.location.href=base_url+'/tesoreria/recaudos/ingresos-internos/ver/'+objData.consecutivo;
                }else{
                    window.location.href=base_url+'/tesoreria/recaudos/transferencia/ver/'+objData.consecutivo;
                }
            }
        },

        save:async function(){
            const vue = this;
            this.objForm["tipo_recaudo"] = this.tipoRecaudo;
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
                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Recaudos/Recaudos/guardar",{method:"POST",body:JSON.stringify(vue.objForm)});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        vue.strGuardado = huella(editables(vue.objForm));
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            permitirSalida();
                            setTimeout(function(){
                                if(vue.tipoRecaudo=="ingresos"){
                                    window.location.href=base_url+'/tesoreria/recaudos/ingresos-internos/ver/'+objData.id
                                }else{
                                    window.location.href=base_url+'/tesoreria/recaudos/transferencia/ver/'+objData.id
                                }
                            },1500);
                        }
                    }else{
                        vue.errores = objData.errores;
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        reflejar:async function(id){
            const vue = this;
            const formData = new FormData();
            formData.append("id",id);
            formData.append("tipo_recaudo",vue.tipoRecaudo);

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
                    const response = await fetch(base_url+"/Tesoreria/Recaudos/Recaudos/reflejar",{method:"POST",body:formData});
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
            if(tipo=="ingresos"){
                if(this.contabilidad == 1){
                    window.location.href = base_url+"/contabilidad/herramientas/comprobante-ingresos-internos/ver/"+id;
                }else{
                    window.location.href = base_url+"/tesoreria/recaudos/ingresos-internos/ver/"+id;
                }
            }else if(tipo=="transferencia"){
                if(this.contabilidad == 1){
                    window.location.href = base_url+"/contabilidad/herramientas/comprobante-transferencia/ver/"+id;
                }else{
                    window.location.href = base_url+"/tesoreria/recaudos/transferencia/ver/"+id;
                }
                
            }else if(tipo=="liquidacion_transferencia"){
                if(this.contabilidad == 1){
                    window.open(base_url+"/contabilidad/herramientas/reconocimiento-transferencia/ver/"+id, '_blank');
                }else{
                    window.open(base_url+"/tesoreria/liquidaciones/transferencia/ver/"+id, '_blank');
                }
                
            }else if(tipo=="liquidacion_ingresos"){
                if(this.contabilidad == 1){
                    window.open(base_url+"/contabilidad/herramientas/reconocimiento-ingresos-internos/ver/"+id, '_blank');
                }else{
                    window.open(base_url+"/tesoreria/liquidaciones/ingresos-internos/ver/"+id, '_blank');
                }
                
            }
        },

        del:async function(id){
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
                    formData.append("tipo_recaudo",vue.tipoRecaudo);

                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Recaudos/Recaudos/delDatos",{method:"POST",body:formData});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        if(vue.$refs.pageType.value == 2){
                            vue.getDatos();
                        }else{
                            vue.getSearch(app.intPagina,"buscar");
                        }

                        Swal.fire("Anulado!",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });

        },

        nextItem:async function(type){
            let vueContext = this;
            if(!(await confirmarDescartar(this.hayCambios))){
                this.intConsecutivo = this.objForm.consecutivo;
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

            if(this.tipoRecaudo=="ingresos"){
                if(this.contabilidad == 1){
                    window.location.href = base_url+"/contabilidad/herramientas/comprobante-ingresos-internos/ver/"+id;
                }else{
                    window.location.href=base_url+'/tesoreria/recaudos/ingresos-internos/ver/'+id
                }
                
            }else{
                if(this.contabilidad == 1){
                    window.location.href = base_url+"/contabilidad/herramientas/comprobante-transferencia/ver/"+id;
                }else{
                    window.location.href = base_url+"/tesoreria/recaudos/transferencia/ver/"+id;
                }
            }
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

        /** Every collection of the last search, not only this page, as an Excel file (transfer collections). */
        excel:function(){
            if(!this.objBuscado){
                Swal.fire("Atención","Realice una búsqueda primero.","warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = base_url+"/tesoreria/recaudos/transferencia/excel";
            Object.entries(this.objBuscado).forEach(([clave,valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        pdf:function(id){
            window.open(
                base_url+"/tesoreria/recaudos/ingresos-internos/pdf/"+id+"/"+
                this.tipoRecaudo, 
                '_blank'
            );
        },
    },
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
