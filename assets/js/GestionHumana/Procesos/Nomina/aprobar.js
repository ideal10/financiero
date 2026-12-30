import { NormaConsulta } from "../../../Components/norma_consulta.js";

const app = Vue.createApp({
    components: { "norma-consulta": NormaConsulta },
    data() {
        return {
            isLoading:false,
            isModalTercero:false,
            isModalAprobarLiquidacion:false,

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

            //Variables
            txtConsecutivo:0,
            arrLiquidaciones:[],
            errores:[],
            arrConsecutivos:[],
            txtEstado:"",
            objTercero:{codigo:"",nombre:""},
            objNormas:{},
            objLiquidacion:{cdp:"",rp:"",solicitud:"",nomina:"",descripcion:"",format_solicitud:"0",format_cdp:"0",format_rp:"0",vigencia:""},
            txtFecha:new Date().toISOString().split("T")[0],
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            strCodigo:"",
            strLiquidacion:"",
            currentController:null,
            intModo:"",
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(this.$refs.normas){
            this.objNormas = JSON.parse(this.$refs.normas.value);
        }
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }
    },
    methods: {

        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Aprobar/Aprobar/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                this.txtConsecutivo = objData.data.id;
                this.objLiquidacion = objData.data;
                this.txtFecha = objData.data.fecha;
                this.objTercero = {codigo:objData.data.codigo,nombre:objData.data.nombre};
                this.objNormas = objData.normas;
                this.arrConsecutivos = objData.consecutivos;
                this.txtEstado = objData.data.estado;
            }else{
                window.location.href=base_url+'/gestion-humana/procesos/nomina/aprobar/ver/'+objData.consecutivo;
            }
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
            formData.append("action","search");
            formData.append("codigo",this.strCodigo);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("tipo",tipoBusqueda);
            formData.append("liquidacion",this.strLiquidacion);
            
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Aprobar/Aprobar/getBuscar",{method:"POST",body:formData,signal});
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

        selectItem:function ({...data},type=""){
            if(type=="tercero"){
                this.objTercero = data;
                this.isModalTercero = false;
            }else{
                this.objLiquidacion = data;
                this.intModo = data.tipo;
                this.isModalAprobarLiquidacion = false;
            }
        },

        save:async function(){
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
                    const data = {
                        "fecha":app.txtFecha,
                        "tercero":app.objTercero.codigo,
                        "liquidacion":app.objLiquidacion.nomina,
                    }

                    app.isLoading = true;
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Aprobar/Aprobar/save",{method:"POST",body:JSON.stringify(data)});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/gestion-humana/procesos/nomina/aprobar/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                        app.errores = objData.errores ? objData.errores : [];
                    }
                }
            });
        },

        update:async function(){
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
                    app.isLoading = true;
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Aprobar/Aprobar/update");
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        app.getSearch(app.intPagina);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        changeStatus:function(item){
            Swal.fire({
                title:"¿Estás segur@ de anular?",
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
                    formData.append("action","change");
                    formData.append("id",item.id);
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Aprobar/Aprobar/changeData",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Anulado correctamente","","success");
                        app.getSearch(app.intPagina);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.getSearch(app.intPagina);
                }
            });

        },

        verAprobacion:function(id){
            window.location.href=base_url+'/gestion-humana/procesos/nomina/aprobar/ver/'+id;
        },

        nextItem:function(type){
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
           window.location.href=base_url+'/gestion-humana/procesos/nomina/aprobar/ver/'+id;
        },

        formatMoney:function(valor){
            valor = new String(valor);
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = valor.split(".");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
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

        pdf:function(){
            window.open(base_url+"/gestion-humana/procesos/nomina/aprobar/pdf/"+this.txtConsecutivo, '_blank');
        }
    },
}).mount("#myapp");
