import Button from "../../../Components/button.js";
import { formatNumber,cleanFormatNumber,openWindow } from "../../../utils/generales.js";
const app = {
    components:{
        "app-button":Button
    },

    data() {
        return {
            isLoading:false,
            txtFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            txtFechaFinal:new Date().toISOString().split("T")[0],
            selectDependencia:"",
            selectTipo:"",
            selectArea:"",
            selectVigencia:"",
            selectFiltroSaldo:"",
            selectFiltroPagar:"",
            arrDependencias:[],
            arrAreas:[],
            arrTipos:[],
            arrInfo:[],
            arrTotal:[],
            arrVigencias:[
                {id:"",nombre:"Todas"},
                {id:1,nombre:"1 - Vigencia actual"},
                {id:2,nombre:"2 - Reservas"},
                {id:3,nombre:"3 - Cuentas por pagar"},
                {id:4,nombre:"4 - Vigencias futuras - vigencia actual"},
                {id:5,nombre:"5 - Vigencias futuras - reservas"},
                {id:6,nombre:"6 - Vigencias futuras - cuentas por pagar"},
            ]
        }
    },

    async mounted() {
        this.getData();
    },
    methods: {
        
        getData:async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(base_url+"/Presupuesto/Reportes/Otros/ConsolidadoCdp/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrAreas = objData.areas;
            this.arrTipos = objData.tipos;
        },

        genData:async function(){
            const formData = new FormData();
            formData.append("action","gen");
            formData.append("fecha_inicial",this.txtFechaInicial);
            formData.append("fecha_final",this.txtFechaFinal);
            formData.append("area",this.selectArea);
            formData.append("dependencia",this.selectDependencia);
            formData.append("tipo",this.selectTipo);
            formData.append("vigencia",this.selectVigencia);
            formData.append("filtro_saldo",this.selectFiltroSaldo);
            formData.append("filtro_pagar",this.selectFiltroPagar);
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Reportes/Otros/ConsolidadoCdp/generar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrInfo = objData.datos;
            this.arrTotal = objData.totales;
        },

        exportData:function(type=""){
            const vue = this;
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=base_url+"/presupuesto/reportes/otros/consolidado-cdp-excel";

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            const filtros = {
                "fecha_inicial":this.txtFechaInicial,
                "fecha_final":this.txtFechaFinal,
                "area":this.selectArea,
                "dependencia":this.selectDependencia,
                "tipo":this.selectTipo,
                "vigencia":this.selectVigencia,
                "filtro_saldo":this.selectFiltroSaldo,
                "filtro_pagar":this.selectFiltroPagar,
                "nombres":{
                    "area":JSON.stringify(vue.arrAreas.filter(function(e){return e.codigo == vue.selectArea})[0]),
                    "dependencia":JSON.stringify(vue.arrDependencias.filter(function(e){return e.codigo == vue.selectDependencia})[0]),
                    "vigencia":this.selectVigencia == "" ? "" : this.arrVigencias[this.selectVigencia].nombre,
                    "tipo":JSON.stringify(vue.arrTipos.filter(function(e){return e.codigo == vue.selectTipo})[0])
                }
            }

            addField("filtros",JSON.stringify(filtros));

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        formatInputNumber:function(data,conFormato, sinFormato) {
            data[conFormato] = formatNumber(cleanFormatNumber(data[conFormato]));
            data[sinFormato] = cleanFormatNumber(data[conFormato]);
        },
    },
}

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;
App.mount("#myapp");
