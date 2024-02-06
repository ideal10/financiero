const URL = 'planeacion/planCompras/editar/plan-editarPlanAnualCompras.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el:"#myapp",
    props:{
        id:0,
        arrData:[]
    },
    mounted(){
        this.getCompra(); 
    },
    methods:{
        getCompra: async function(){
            const formData = new FormData();
            this.id = new URLSearchParams(window.location.search).get('id');
            if(this.id > 0){
                formData.append("id",this.id);
                const response = await fetch(URL,{method:'POST',body:formData});
                this.arrData = await response.json();
                console.log(this.arrData);
            }else{
                window.location.href="plan-plancomprasbuscar"
            }
        }
    }
})