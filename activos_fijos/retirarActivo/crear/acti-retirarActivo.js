const URL = 'activos_fijos/retirarActivo/crear/acti-retirarActivo.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            tipoMov: '',
            consecutivo: 0,
            fecha: '',
            descripcion: '',
            activo: [],
            listadoActivos: [],
            modalActivos: false,
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            const formData = new FormData();
            formData.append("action","getData");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();

            this.consecutivo = objData.consecutivo;
        },

        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
            
        },
    },
    computed:{

    }
})
