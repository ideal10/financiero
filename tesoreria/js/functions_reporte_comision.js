const URL ='tesoreria/controllers/ReporteComisionController.php';
const URLEXPORT ='tesoreria/controllers/ReporteComisionExportController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            strBuscar:"",
            strObligacion:"",
            strFecha:new Date().toISOString().split("T")[0],
            strFechaInicial: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal: new Date().toISOString().split("T")[0],
            strDocumento:"",
            selectPorPagina:25,
            arrData:[],
            arrBotones:[],
            arrExport:[],
        }
    },
    mounted() {
        this.getSearch();
    },
    methods: {
        exportData:function(type){
            if(app.arrData.length == 0){
                Swal.fire("Atención!","No puede exportar sin datos.","warning");
                return false;
            }
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=URLEXPORT;

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("action",type);
            addField("fecha_inicial",this.strFechaInicial);
            addField("fecha_final",this.strFechaFinal);
            addField("data",JSON.stringify(this.arrData));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
        getSearch:async function (intPagina=1){
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("buscar",this.strBuscar);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("obligacion",this.strObligacion);
            formData.append("documento",this.strDocumento);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.$refs.refTable.innerHTML = objData.html;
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
