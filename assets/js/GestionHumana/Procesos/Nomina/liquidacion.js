import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
var app = {
    components:{
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
    },
    data() {
        return {
            //Filtros y paginacion
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            arrData:[],
            arrBotones:[],

            //Variables
            isLoading:false,
            intPageVal: "",
            intTipoPago:1,
            txtConsecutivo:0,
            txtMes:"",
            txtVigencia:0,
            arrSearch:[],
            arrSearchCopy:[],
            txtSearch:"",
            txtFecha:new Date().toISOString().split("T")[0],
            searchFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            searchFechaFinal:new Date().toISOString().split("T")[0],
            searchCodigo:"",
            txtResultados:0,
            arrConsecutivos:[],
            arrNovedades:[],
            arrLiquidacion:[],
            arrDescuentos:[],
            arrRetenciones:[],
            arrLiquidaciones:[],
            arrNeto:[],
            arrParafiscales:[],
            arrInfo:[],
            objNovedad:{det:[]},
            txtEstado:"",
            selectNovedad:"",
            selectLiquidaciones:[],
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        this.intTipoPago = this.$refs.tipoPago.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getData();
        }
    },
    methods: {
        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            formData.append("tipo",this.intTipoPago);
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                const detalle = objData.data.detalle;
                this.txtConsecutivo = objData.data.id;
                this.txtMes = objData.data.mes;
                this.txtFecha = objData.data.fecha;
                this.txtVigencia = objData.data.vigencia;
                this.txtEstado = objData.data.estado;
                this.arrConsecutivos = objData.consecutivos;
                this.txtEstado = objData.data.estado;
                this.arrNeto = detalle.neto;
                this.arrLiquidacion = detalle.liquidacion;
                this.arrInfo = objData.data;
            }else{
                if(this.intTipoPago == 1){
                    window.location.href=base_url+'/gestion-humana/procesos/nomina/pagos/ver/'+objData.consecutivo;
                }else{
                    window.location.href=base_url+'/gestion-humana/procesos/nomina/planilla/ver/'+objData.consecutivo;
                }
            }
        },
        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("fecha_inicial",this.searchFechaInicial);
            formData.append("fecha_final",this.searchFechaFinal);
            formData.append("codigo",this.searchCodigo);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo",this.intTipoPago);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/getSearch",{method:"POST",body:formData});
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
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            formData.append("tipo",this.intTipoPago);
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/getData",{method:"POST",body:formData});
            const objData = await response.json();
            if(this.intTipoPago == 1){
                this.arrNovedades = objData;
            }else{
                this.arrLiquidaciones = objData;
            }
        },
        getSelectedNovedad:async function(){
            if(this.selectNovedad !="" || this.filterLiquidaciones.length > 0){
                const formData = new FormData();
                formData.append("tipo",this.intTipoPago);
                formData.append("codigo",this.selectNovedad);
                formData.append("liquidaciones",JSON.stringify(this.filterLiquidaciones));
                const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/getSelectNov",{method:"POST",body:formData});
                const objData = await response.json();
                this.arrLiquidacion = objData.liquidacion;
                this.arrDescuentos = objData.descuentos;
                this.arrParafiscales = objData.parafiscales;
                this.arrRetenciones = objData.retenciones;
                this.arrNeto = objData.neto;
            }
        },
        exportData:function(){
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=base_url+"/gestion-humana/procesos/nomina/pagos/excel";

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("action","excel");
            addField("fecha_inicial",this.txtFechaInicial);
            addField("fecha_final",this.txtFechaFinal);
            addField("tipo",this.intTipoPago);
            addField("data",JSON.stringify(this.arrInfo));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
        save:async function(){
            const vueObject = this;
            if(this.selectNovedad=="" && this.filterLiquidaciones.length == 0){
                Swal.fire("Atención!","Debe seleccionar la novedad a liquidar","warning");
                return false;
            }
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
                    formData.append("action","save");
                    formData.append("novedad",JSON.stringify(vueObject.arrNovedades.filter(function(e){return e.id == vueObject.selectNovedad})[0]));
                    formData.append("data",JSON.stringify(vueObject.arrLiquidacion));
                    formData.append("descuentos",JSON.stringify(vueObject.arrDescuentos));
                    formData.append("retenciones",JSON.stringify(vueObject.arrRetenciones));
                    formData.append("liquidaciones",JSON.stringify(vueObject.filterLiquidaciones));
                    formData.append("tipo_pago",vueObject.intTipoPago);
                    formData.append("consecutivo",vueObject.txtConsecutivo);
                    formData.append("fecha",vueObject.txtFecha);
                    vueObject.isLoading = true;
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObject.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        setTimeout(function(){
                            if(vueObject.intTipoPago == 1){
                                window.location.href=base_url+'/gestion-humana/procesos/nomina/pagos/ver/'+objData.id;
                            }else{
                                window.location.href=base_url+'/gestion-humana/procesos/nomina/planilla/ver/'+objData.id;
                            }
                        },1500);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
        changeStatus:function(item,modo){
            const vueObject = this;
            Swal.fire({
                title:modo == 0 ? "¿Estás seguro de anular esta liquidación?" : "¿Estás seguro de eliminar esta liquidación?",
                text:"Tendrás que volverla a hacer...",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("action","change");
                    formData.append("modo",modo);
                    formData.append("id",item.id);
                    formData.append("tipo",vueObject.intTipoPago);
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/changeData",{method:"POST",body:formData});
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
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            if(this.intTipoPago == 1){
                window.location.href=base_url+'/gestion-humana/procesos/nomina/pagos/ver/'+id;
            }else{
                window.location.href=base_url+'/gestion-humana/procesos/nomina/planilla/ver/'+id;
            }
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
        viewEdit:function(id){
            if(this.intTipoPago == 1){
                window.location.href=base_url+'/gestion-humana/procesos/nomina/pagos/ver/'+id;
            }else{
                window.location.href=base_url+'/gestion-humana/procesos/nomina/planilla/ver/'+id;
            }
        }
    },
    computed:{
        filterLiquidaciones:function(){
            return this.arrLiquidaciones.filter(function(e){return e.is_checked;});
        }
    }
}
Vue.createApp(app).mount("#myapp");