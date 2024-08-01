const URL ='contabilidad_vue/operacion_reciproca/cont-reciproca.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            selectVigencia: new Date().getFullYear(),
            selectPeriodo:1,
            arrPeriodos:[],
            arrVigencias:[],
            arrData:[],
            total:0
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        setVigencias:function(){
            for (let i = this.selectVigencia-2; i <= this.selectVigencia; i++) {
                this.arrVigencias.push(i);
            }
            this.arrVigencias.sort(function(a,b){return b-a});
        },
        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrPeriodos = objData.periodos;
            this.setVigencias();
        },
        getBalance: async function(){
            let vueContext = this;
            let periodo = this.arrPeriodos.filter(function(e){return e.id == vueContext.selectPeriodo})[0].periodo;
            const formData = new FormData();
            formData.append("action","balance");
            formData.append("vigencia",this.selectVigencia);
            formData.append("periodo",periodo);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.total =objData.total;
        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
    },
    computed:{

    }
})
