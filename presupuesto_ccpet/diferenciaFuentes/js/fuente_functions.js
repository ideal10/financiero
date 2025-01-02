const URL = "presupuesto_ccpet/diferenciaFuentes/controllers/fuente_controller.php";
const URLEXCEL = "plan-indicativoExcel.php";

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading: false,
            fuentes: [],
            vigencias: [],
            vigenciaSelected: '',
        }
    },
    mounted() {
        this.get();
    },
    methods: {
        /* metodos para traer información */
        async get() {
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.vigencias = objData.vigencias;
            this.vigenciaSelected = this.vigencias[0].vigencia;
        },

        async getFuentes() {
            if (this.vigenciaSelected == '') {
                Swal.fire("Atención!","Debe seleccionar una vigencia","warning");
                return;
            }

            const formData = new FormData();
            formData.append("action","fuentes");
            formData.append("vigencia",this.vigenciaSelected);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.fuentes = objData.fuentes;
        },
        /* metodos para procesar información */
    
        /* Metodos para guardar o actualizar información */
        
        /* Formatos para mostrar información */
        viewFormatNumber: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
        },
        /* enviar informacion excel o pdf */
        excel() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = URLEXCEL;       
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }
    },
    computed:{

    }
})
