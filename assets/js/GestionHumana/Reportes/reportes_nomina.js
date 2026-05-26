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
            const response = await fetch(base_url+"/GestionHumana/Reportes/ReportesNomina/getBuscar",{method:"POST",body:formData});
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

        exportData:function(tipo,id,tipoPago){
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";

            if(tipo == "excel"){
                form.action=base_url+"/gestion-humana/reportes/reportes-nomina-exportar/"+id;
            }else{
                form.action=base_url+"/gestion-humana/reportes/reportes-nomina-exportar/"+id;
            }

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            addField("tipo",tipoPago);

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
})
