import Button from "../../Components/button.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../Components/multiselect/multiselect.js";
const app = {
    components:{
        "app-button":Button,
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
    },
    data() {
        return {
            //Otros
            isLoading:false,

            //Variables
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            selectPago:"",
            selectVigencias:[],
            arrData:[],
            arrVigencias:[
                {id:1,nombre:"Vigencia actual"},
                {id:2,nombre:"Reservas"},
                {id:3,nombre:"Cuentas por pagar"},
                {id:4,nombre:"Vigencias futuras - vigencia actual"},
                {id:5,nombre:"Vigencias futuras - reservas"},
                {id:6,nombre:"Vigencias futuras - cuentas por pagar"},
                {id:7,nombre:"Vigencias Expiradas"},
            ],
        };
    },

    mounted(){

    },

    methods: {
        generar:async function(){
            let obj = {
                "vigencias":this.selectVigencias.map(function(e){return `'${e.split("-")[0]}'`}),
                "fecha_inicial":this.strFechaInicial,
                "fecha_final":this.strFechaFinal,
                "pago":this.selectPago
            }

            //this.isLoading = true;
            const response = await fetch(base_url+"/Informes/Presupuesto/FormatoFut/getFormato05",{method:"POST",body:JSON.stringify(obj)});
            const objData = await response.json();
            //this.isLoading = false;
            
            this.arrData = objData.data;
        },
    }
};
Vue.createApp(app).mount("#myapp");
