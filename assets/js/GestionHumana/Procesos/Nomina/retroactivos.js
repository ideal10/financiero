var app = new Vue({
    el:"#myapp",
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
            arrNeto:[],
            arrParafiscales:[],
            arrInfo:[],
            objNovedad:{det:[]},
            txtEstado:"",
            selectNovedad:"",
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData:async function(){
            const formData = new FormData();
            formData.append("retroactivo",1);
            const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/getData",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrNovedades = objData;
        },
        getSelectedNovedad:async function(){
            if(this.selectNovedad !=""){
                const formData = new FormData();
                formData.append("retroactivo",1);
                formData.append("codigo",this.selectNovedad);
                const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/getSelectNov",{method:"POST",body:formData});
                const objData = await response.json();
                if(objData.status === false){
                    this.arrLiquidacion = [];
                    this.arrDescuentos = [];
                    this.arrParafiscales = [];
                    this.arrRetenciones = [];
                    this.arrNeto = [];
                    this.selectNovedad = "";
                    Swal.fire("Atención!",objData.msg,"warning");
                    return false;
                }
                this.arrLiquidacion = objData.liquidacion;
                this.arrDescuentos = objData.descuentos;
                this.arrParafiscales = objData.parafiscales;
                this.arrRetenciones = objData.retenciones;
                this.arrNeto = objData.neto;
            }
        },
        save:async function(){
            if(this.selectNovedad==""){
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
                    formData.append("retroactivo",1);
                    formData.append("tipo_pago",1);
                    formData.append("novedad",JSON.stringify(app.arrNovedades.filter(function(e){return e.id == app.selectNovedad})[0]));
                    formData.append("data",JSON.stringify(app.arrLiquidacion));
                    formData.append("descuentos",JSON.stringify(app.arrDescuentos));
                    formData.append("retenciones",JSON.stringify(app.arrRetenciones));
                    formData.append("consecutivo",app.txtConsecutivo);
                    formData.append("fecha",app.txtFecha);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Nomina/Liquidacion/Liquidacion/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        setTimeout(function(){
                            window.location.href=base_url+'/hum-nomina-liquidar-editar?id='+objData.id;
                        },1500);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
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
    },
})
