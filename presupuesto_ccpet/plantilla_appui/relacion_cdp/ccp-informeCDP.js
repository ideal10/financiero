const URL ='presupuesto_ccpet/plantilla_appui/relacion_cdp/ccp-informeCDP.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            arrData:[]
        }
    },
    mounted() {

    },
    methods: {
        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
            formData.append("fecha_inicial",document.querySelector("#fechaInicial").value);
            formData.append("fecha_final",document.querySelector("#fechaFinal").value);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            this.arrData = await response.json();
            this.isLoading = false;
        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
    },
    computed:{

    }
})
