import Button from "../../Components/button.js";
import { formatNumber,cleanFormatNumber,openWindow } from "../../utils/generales.js";

const app = {
    components:{
        "app-button":Button
    },

    data() {
        return {
            isLoading:false,
            isModalCuentasBancarias:false,
            isModalLiquidaciones:false,
            isModalMedioPago:false,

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
            isSsf:false,
            strFecha:new Date().toISOString().split("T")[0],
            intConsecutivo:"",
            txtTotal:0,
            strConcepto:"",
            selectRecaudo:"banco",
            arrMediosDePago:[],
            arrPres:[],
            errores:{},
            objTercero:{nombre:"",codigo:""},
            objLiquidacion:{nombre:"",codigo:""},
            objCuenta:{cuenta_banco:"",codigo:""},
            recibo:{id_recaudo:"",valortotal:0,estado:"",id_recaudo:"",pres:[],det:[], banco:{nombre:"",cuenta_banco:""}},

            objForm: {
                consecutivo: "",
                fecha: new Date().toISOString().split("T")[0],
                forma: "banco",
                banco: { cuenta_banco: "", nombre: "" },
                tercero: { cedulanit: "", nombre: "" },
                concepto: "",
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
                }
            },
        }
    },

    async mounted() {
        const intPageVal = this.$refs.pageType.value;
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
            const response = await fetch(base_url+"/Tesoreria/Recaudos/RecaudoIngresosInternos/getDatosIniciales");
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

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Recaudos/RecaudoIngresosInternos/getBuscar",{method:"POST",body:formData});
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

        selectItem: function (data, type = "") {
            if (type == "liquidaciones") {
                this.objForm.liquidacion = data;
                this.isModalLiquidaciones = false;
            } else if (type == "bancos") {
                this.objForm.banco = data;
                this.isModalCuentasBancarias = false;
            }
        },

        getDatos:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);

            this.isLoading = true;
            const response = await fetch(base_url+"/Tesoreria/Recaudos/RecaudoIngresosInternos/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;

            if(objData.status){
                const data = objData.data;
                this.recibo = data;
                this.intConsecutivo = this.recibo.id_recaudo;
                this.arrConsecutivos =  objData.consecutivos;
                this.isSsf = this.recibo.mediopago != 1 ? true : false;
                this.selectRecaudo = this.isSsf ? "ssf" : "banco";
                
                if(this.selectRecaudo != "banco"){
                    const reciboMedio = this.recibo.mediopago;
                    const arrMediosDePago = objData.medios_pago;
                    const cuenta = arrMediosDePago.filter(function(e){return e.medio_pago == reciboMedio});
                    this.recibo['cuenta'] = cuenta.length > 0 ? cuenta[0] : {cuenta_banco:"",nombre:""};
                }
            }else{
                window.location.href=base_url+'/tesoreria/recaudos/transferencia/ver/'+objData.consecutivo;
            }
        },

        save:async function(){
            const vue = this;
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

                    formData.append("data",JSON.stringify(vue.objLiquidacion));
                    formData.append("mov",vue.selectMovimiento);
                    formData.append("tipo",vue.selectRecaudo);
                    formData.append("cuenta",JSON.stringify(vue.objCuenta));
                    formData.append("fecha",vue.strFecha);
                    formData.append("is_ssf",vue.isSsf);
                    
                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Recaudos/RecaudoIngresosInternos/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/tesoreria/recaudos/ingresos-internos/ver/'+objData.id
                            },1500);
                        }
                    }else{
                        vue.errores = objData.errores;
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        view:function(id,tipo=""){
            if(tipo==""){
                window.location.href=base_url+'/tesoreria/recaudos/ingresos-internos/ver/'+id
            }else{
                window.open(base_url+"/tesoreria/liquidaciones/ingresos-internos/ver/"+id, '_blank');
            }
        },

        del:function(id){
            const vue = this;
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

                    vue.isLoading = true;
                    const response = await fetch(base_url+"/Tesoreria/Recaudos/RecaudoIngresosInternos/delDatos",{method:"POST",body:formData});
                    const objData = await response.json();
                    vue.isLoading = false;

                    if(objData.status){
                        vue.getSearch(app.intPagina,"buscar");
                        Swal.fire("Anulado!",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });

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

        nextItem:function(type){
            let vueContext = this;
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && vueContext.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && vueContext.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
           window.location.href=base_url+'/tesoreria/recaudos/ingresos-internos/ver/'+id;
        },

        pdf:function(){
            window.open(base_url+"/tesoreria/recaudos/ingresos-internos/pdf/"+this.intConsecutivo, '_blank');
        }
    },
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
