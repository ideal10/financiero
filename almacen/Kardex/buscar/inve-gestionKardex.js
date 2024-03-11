const URL ='almacen/Kardex/buscar/inve-gestionKardex.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            arrData:[]
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            let formData = new FormData();
            formData.append("action","get");
            
            const response = await fetch(URL,{method:"POST",body:formData});
            this.arrData = await response.json();
            console.log(this.arrData);
        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
    },
})