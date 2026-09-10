import Button from "../../Components/button.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../Components/multiselect/multiselect.js";
import { formatNumber, cleanFormatNumber, openWindow } from "../../utils/generales.js";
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
            selectSecciones: [],
            arrData:[],
            arrSecciones:[],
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
        this.getDatosIniciales();
    },

    methods: {
        async getDatosIniciales(){
            const response = await fetch(base_url+"/Informes/Presupuesto/FormatoFut/getDatosIniciales");
            const objData = await response.json();

            this.arrSecciones = objData.secciones;
            this.selectSecciones = [this.arrSecciones[0].codigo];
            this.selectVigencias = [this.arrVigencias[0].id];
        },

        generar:async function(){
            let obj = {
                "vigencias":this.selectVigencias.map(function(e){return `'${e.split("-")[0]}'`}),
                "secciones":this.selectSecciones.map(function(e){return `'${e.split("-")[0]}'`}),
                "fecha_inicial":this.strFechaInicial,
                "fecha_final":this.strFechaFinal,
                "pago":this.selectPago
            }

            this.isLoading = true;
            const response = await fetch(base_url+"/Informes/Presupuesto/FormatoFut/getFormato05",{method:"POST",body:JSON.stringify(obj)});
            const objData = await response.json();
            this.isLoading = false;
            
            this.arrData = objData.secciones;
        },

        exportar:async function(tipo){
            let obj = {
                "vigencias":this.selectVigencias.map(function(e){return `'${e.split("-")[0]}'`}),
                "secciones":this.selectSecciones.map(function(e){return `'${e.split("-")[0]}'`}),
                "fecha_inicial":this.strFechaInicial,
                "fecha_final":this.strFechaFinal,
                "pago":this.selectPago
            }

            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action = base_url+"/informes/presupuesto/fut/exportar-formato-05";

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            addField("data",JSON.stringify(obj));

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }
    }
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
