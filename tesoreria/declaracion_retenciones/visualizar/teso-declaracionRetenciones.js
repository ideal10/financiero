const URL ='tesoreria/declaracion_retenciones/visualizar/teso-declaracionRetenciones.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            txtFechaInicial:new Date().toISOString().split("T")[0],
            txtFechaFinal:new Date().toISOString().split("T")[0],
            selectDestino:"",
            selectTipo:"T",
            selectRetenciones:"",
            arrData:[],
            arrDataCopy:[]
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            const vueContext = this;
            const formData = new FormData();
            formData.append("action","get");
            formData.append("fecha_inicial",this.txtFechaInicial);
            formData.append("fecha_final",this.txtFechaFinal);
            formData.append("destino",this.selectDestino);
            formData.append("tipo",this.selectTipo);
            formData.append("retenciones",this.selectRetenciones);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData;
            this.filtro();
            this.isLoading = false;
        },
        filtro:function(){
            const vueContext = this;
            this.arrDataCopy = this.arrData.filter(function(e){
                return e.destino == vueContext.selectDestino &&
                vueContext.selectTipo == (vueContext.selectTipo == "T" ? e.todo : e.sigla);
            });
        },
    },
    computed:{

    }
})
