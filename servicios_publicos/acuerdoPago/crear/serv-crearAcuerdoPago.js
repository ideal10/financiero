const URL ='presupuesto_ccpet/auxiliar_cuenta_ingresos/ccp-auxiliarIngresos.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            codAcuerdo: 0,
            fechaAcuerdo: '',
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            
        },
        
        printExcel:function(){
            
        },

        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
    },
    computed:{

    }
})
