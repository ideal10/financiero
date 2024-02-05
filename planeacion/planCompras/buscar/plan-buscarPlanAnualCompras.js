const URL = 'planeacion/planCompras/buscar/plan-buscarPlanAnualCompras.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el:'#myapp',
    data:{
        arrData:[],
        arrDataCopy:[],
        search: '',
    }, 
    async mounted() {
        await this.show();
    },
    methods:{
        show:  async function(){
            let strDescripcion = this.search;
            const formData = new FormData();
            
            formData.append("strDescripcion", strDescripcion);

            const response = await fetch(URL,{method:'POST',body: formData});
            this.arrData = await response.json();
            this.arrDataCopy = await this.arrData;

        },
        formatoNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
        buscar: async function() {
            alert("a");
            const data2 = this.arrDataCopy.data;
            var text = this.search;
            var resultado = [];
            resultado = await filtroEnArrayDeObjetos({'data': data2, 'text': text});
            this.arrData.data = resultado;
        }
    }
})