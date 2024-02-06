const URL = 'planeacion/planCompras/buscar/plan-buscarPlanAnualCompras.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el:'#myapp',
    data:{
        arrData:[],
        arrDataCopy:[],
        results:0,
        searchValue: ''
    }, 
    async mounted() {
        await this.show();
    },
    methods:{
        show:  async function(){
            const response = await fetch(URL);
            this.arrData = await response.json();
            this.arrDataCopy = await this.arrData;
            this.results = await this.arrData.length;

        },
        edit: function(codPlan,vigencia){
            window.location.href='contra-plancompraseditar.php?codid='+codPlan+'&vigen='+vigencia;
        },
        search: async function() {
            const data = this.arrDataCopy;
            let text = this.searchValue;
            let resultado = [];
            resultado = await filtroEnArrayDeObjetos({'data': data, 'text': text});
            this.arrData = resultado;
            this.results = this.arrData.length

        },
        printPDF: function(){
            window.open('plan-plancompraspdf.php','_blank')
        },
        printExcel: function(){
            window.open('plan-plancomprasexcel.php','_blank')
        },
        formatoNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        }
    }
})