const URL ='almacen/Articulos/buscar/inve-buscarArticulo.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            strSearch:"",
            arrData:[]

        }
    },
    mounted() {
        this.search();
    },
    methods: {
        search: async function(){
            this.isLoading = true;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("search",this.strSearch);
            const response = await fetch(URL,{method:"POST",body:formData});
            this.arrData = await response.json();
            this.isLoading = false;
        }
    },
})