const URL = 'planeacion/planCompras/buscar/plan-buscarPlanAnualCompras.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el:'#myapp',
    data:{
        arrData:[],
        arrDataCopy:[],
        results:0,
        searchValue: '',
        tableData: ''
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
        edit: function(id){
            window.location.href='plan-planAnualComprasEditar.php?id='+id;
        },/*
        search: async function() {
            const data = this.arrDataCopy;
            
            let text = this.searchValue;
            let resultado = [];
            resultado = await filtroEnArrayDeObjetos({'data': data, 'text': text});
            
            this.arrData = resultado;
            this.results = this.arrData.length

        }*/
        search: function(){
            let text = this.searchValue.toLowerCase();
            const rows = this.$refs.tableData.children;
			let total = 0;
            for (let j = 0; j < rows.length; j++) {
				let string = rows[j].getAttribute("data-r").toLowerCase();
				if(string.includes(text)){
					total++;
					rows[j].style.display="";
				}else{
					rows[j].style.display="none";
				}
			}  
            this.results = total;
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