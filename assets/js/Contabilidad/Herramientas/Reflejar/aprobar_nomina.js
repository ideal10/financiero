var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,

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
            strCodigo:"",
            strLiquidacion:"",

            //Variables
             txtConsecutivo:0,
            arrLiquidaciones:[],
            arrSearch:[],
            arrSearchCopy:[],
            selectLiquidacion:"",
            txtSearch:"",
            txtResultados:0,
            arrConsecutivos:[],
            txtEstado:"",
            objTercero:{codigo:"",nombre:""},
            objLiquidacion:{cdp:"",rp:"",solicitud:"",nomina:"",descripcion:"",format_solicitud:"0",format_cdp:"0",format_rp:"0",vigencia:""},
            arrTerceros:[],
            arrTercerosCopy:[],
            arrAprobados:[],
            txtFecha:new Date().toISOString().split("T")[0],
            searchCodigo:"",
            searchLiquidacion:"",
            selectMovimiento:"201",
            txtDescripcionRev:"",
            txtFechaRev:new Date().toISOString().split("T")[0],
            selectRevLiquidacion: "",
            
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getDatos();
        }else if(intPageVal == 3){
            this.getSearch(1,"buscar");
        }
    },
    methods: {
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
            formData.append("liquidacion",this.strLiquidacion);
            this.isLoading = true;
            const response = await fetch(base_url+"/Contabilidad/Herramientas/Reflejar/AprobarNomina/AprobarNomina/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.arrExportData = objData.full_data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.arrEstados = objData.estados;
            this.getBotones();
        },
        getDatos:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Contabilidad/Herramientas/Reflejar/AprobarNomina/AprobarNomina/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                this.txtConsecutivo = objData.data.id;
                this.objLiquidacion ={
                    cdp:objData.data.cdp,
                    rp:objData.data.rp,
                    solicitud:objData.data.solicitud,
                    nomina:objData.data.nomina,
                    descripcion:objData.data.descripcion,
                    format_solicitud:objData.data.format_solicitud,
                    format_cdp:objData.data.format_cdp,
                    format_rp:objData.data.format_rp,
                    vigencia:objData.data.vigencia,
                    estado:objData.data.estado,
                    comprobante:objData.data.comprobante,
                    reversado:objData.data.reversado
                };
                this.txtFecha = objData.data.fecha;
                this.objTercero = {codigo:objData.data.codigo,nombre:objData.data.nombre};
                this.arrConsecutivos = objData.consecutivos;
                this.txtEstado = objData.data.estado;
            }else{
                window.location.href=`${base_url}/contabilidad/herramientas/reflejar/aprobar-nomina/ver/${objData.consecutivo}`;
            }
        },
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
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
        reflejar:function(id=""){
            Swal.fire({
                title:"¿Estás seguro de reflejar?",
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
                    formData.append("masivo",id != "" ? 0 : 1)
                    app.isLoading = true;
                    const response = await fetch(base_url+"/Contabilidad/Herramientas/Reflejar/AprobarNomina/AprobarNomina/reflejar",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });

        },
        nextItem:function(type){
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            console
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=`${base_url}/contabilidad/herramientas/reflejar/aprobar-nomina/ver/${id}`;
        },
    },
})
