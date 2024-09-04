const URL = 'servicios_publicos/reporteSeguimientoRecaudos/serv-reporteSeguimientoRecaudos.php';
const URLPDF = '';
const URLEXCEL = '';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,

            fechaIni: '',
            fechaFin: '',
            datos: [],
        }
    },
    mounted() {
        
    },
    methods: {
        searchData: async function(){

            if (this.fechaIni != "" && this.fechaFin != "") {
                const formData = new FormData();
                formData.append("action","searchData");
                formData.append("fechaIni",this.fechaIni);
                formData.append("fechaFin",this.fechaFin);
                this.isLoading = true;
                const response = await fetch(URL,{method:"POST",body:formData});
                const objData = await response.json();
                this.isLoading = false;
                this.datos = objData;
            }
            else {
                Swal.fire("Error","Debes llenar las fechas de inicio y fin","error");
            }
        },

        // downloadFormat: function(format) {
        //     const form = document.createElement("form");
        //     form.method = "post";
        //     form.target = "_blank";
        //     if (format == 'pdf') {
        //         form.action = URLPDF;
        //     }
        //     else if (format == 'excel') {
        //         form.action = URLEXCEL;
        //     }
            
        //     function addField(name,value){
        //         const input = document.createElement("input");
        //         input.type="hidden";
        //         input.name=name;
        //         input.value = value;
        //         form.appendChild(input);
        //     }
         
        //     addField("datos", JSON.stringify(this.arrAcuerdos));
        
        //     document.body.appendChild(form);
        //     form.submit();
        //     document.body.removeChild(form);
        // },

        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);      
        },
    },
    computed:{

    }
})
