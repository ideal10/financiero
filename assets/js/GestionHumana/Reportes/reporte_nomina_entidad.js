var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalContratosLaborales:false,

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
            arrReporte:[],

        }
    },
    mounted() {
        this.getSearch();
    },
    methods: {
        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("codigo",this.strCodigo);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Reportes/ReporteEntidad/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
        },
        genReporte:async function(){
            if(this.objContrato.id != ""){
                const formData = new FormData();
                formData.append("id",this.objContrato.id);
                formData.append("fecha_inicial",this.strFechaInicial);
                formData.append("fecha_final",this.strFechaFinal);
                const response = await fetch(base_url+"/GestionHumana/Reportes/DesprendibleNomina/getDesprendible",{method:"POST",body:formData});
                const objData = await response.json();
                if(objData.status){
                    this.arrReporte = objData.data.data;
                    this.objContrato.neto = objData.data.tercero.neto;
                    this.objContrato.total_ingresos = objData.data.tercero.total_ingresos;
                    this.objContrato.total_descuentos = objData.data.tercero.total_descuentos;
                    this.objContrato.dias = objData.data.tercero.dias;
                }else{
                    Swal.fire("Error",objData.msg,"error");
                }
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
    },
})
