var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalContratosLaborales:false,
            isModalTiposPagosNomina:false,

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
            strTercero:"",
            selectTipoContrato:"",

            //Variables
            objContrato:{id:"",tercero:"",nombre_tercero:"",total_ingresos:0,total_descuentos:0,neto:0,nombre_cargo:"",dias:0},
            objTipoPago:{codigo:"00",nombre:"Todos", estado:""},
            arrReporte:[],
            arrReporteTipoPago:[],
            arrMeses:[],
            intMes:"",
            
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData:async function(){
            const response = await fetch(base_url+"/GestionHumana/Reportes/DesprendibleNomina/getData");
            const objData = await response.json();
            this.arrMeses = objData;
        },
        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("codigo",this.strCodigo);
            formData.append("tercero",this.strTercero);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",strBuscar);
            formData.append("tipo_contrato",this.selectTipoContrato);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Reportes/DesprendibleNomina/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.arrExportData = objData.full_data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            if(tipoBusqueda == "contratos_laborales" && inputBusqueda != ""){
                this.objContrato = this.arrData.length > 0 ? this.arrData[0] : {cedulanit:"",nombre:""};
                this.genReporte();
            }else if(tipoBusqueda == "variables_de_pago" && inputBusqueda != ""){
                this.objTipoPago = this.arrData.length > 0 ? this.arrData[0] : {cedulanit:"",nombre:""};
                //this.genReporte();
            }
            this.getBotones();
        },
        genReporte:async function(){
            if(this.objContrato.id != ""){
                const formData = new FormData();
                formData.append("id",this.objContrato.id);
                formData.append("fecha_inicial",this.strFechaInicial);
                formData.append("fecha_final",this.strFechaFinal);
                formData.append("mes",this.intMes);
                formData.append("codigo",this.objTipoPago.codigo);
                const response = await fetch(base_url+"/GestionHumana/Reportes/DesprendibleNomina/getDesprendible",{method:"POST",body:formData});
                const objData = await response.json();
                if(objData.status){
                    this.arrReporte = objData.data.data;
                    this.objContrato.neto = objData.data.tercero.neto;
                    this.objContrato.total_ingresos = objData.data.tercero.total_ingresos;
                    this.objContrato.total_descuentos = objData.data.tercero.total_descuentos;
                    this.objContrato.dias = objData.data.tercero.dias;
                }else{
                    this.arrReporte = [];
                    this.objContrato.total_ingresos = 0;
                    this.objContrato.total_descuentos = 0;
                    this.objContrato.neto = 0;
                }
            }
        },
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
        selectItem:function ({...data}, tipo){
            if(tipo == "contratos_laborales"){
                this.objContrato = data;
                this.isModalContratosLaborales = false;
                this.strBuscar = "";
                this.strCodigo = "";
                this.strTercero = "";
                this.selectTipoContrato = "";
            }else  if(tipo == "variables_de_pago"){
                this.objTipoPago = data;
                this.isModalTiposPagosNomina = false;
                this.strBuscar = "";
                this.strCodigo = "";
            }
            this.genReporte();
        },
        exportarDatos:function(){
            if(this.arrReporte.length == 0){
                Swal.fire("Atención!","Debe tener datos para generar el reporte.","warning");
                return false;
            }
            window.open(base_url+"/GestionHumana/Reportes/DesprendibleNomina/pdf/"+this.objContrato.id+"/"+this.strFechaInicial+"/"+this.strFechaFinal+"/"+this.objTipoPago.codigo+"/"+this.intMes,'','');mypop.focus();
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
    },
})
