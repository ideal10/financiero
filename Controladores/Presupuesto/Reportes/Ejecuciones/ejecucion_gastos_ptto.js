import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import Button from "../../../Components/button.js";
import {filterArray} from "../../../utils/arrays.js";
const app = {
    components:{
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
        "app-button":Button
    },
    data() {
        return {
            isLoading:false,
            isModalExcel:false,
            modalCuentasGastosPtto:false,

            //Variables
            strBuscar:"",
            strCuentaInicial:"",
            strCuentaFinal:"",
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            selectTipoCuenta:"funcionamiento",
            selectTipoRango:1,
            selectSituacion:"",
            selectSecciones:[],
            selectDependencias:[],
            selectVigencias:[],
            selectFuentes:[],
            selectTipos:[],
            selectCuentas:[],
            selectClasificadores:[],
            arrClasificadores:[],
            arrSecciones:[],
            arrTipos:[],
            arrDependencias:[],
            arrFuentes:[],
            arrAreas:[],
            arrExportData:[],
            arrData:[],
            arrVigencias:[
                {id:1,nombre:"Vigencia actual"},
                {id:2,nombre:"Reservas"},
                {id:3,nombre:"Cuentas por pagar"},
                {id:4,nombre:"Vigencias futuras - vigencia actual"},
                {id:5,nombre:"Vigencias futuras - reservas"},
                {id:6,nombre:"Vigencias futuras - cuentas por pagar"},
            ]
        }
    },
    mounted() {
        this.getDatos()  
    },
    methods: {
        getCuentasCcpet:async function(){
            const formData = new FormData();
            formData.append("tipo",this.selectTipoCuenta);
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/getCuentasCcpet",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData;
        },
        getDatos:async function(){
            const response = await fetch(base_url+"/Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/getDatos");
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrTipos = objData.tipos;
            this.arrFuentes = objData.fuentes;
            this.arrSecciones = objData.secciones;
            this.arrClasificadores = objData.clasificadores;
            this.selectSecciones = [this.arrSecciones[0].codigo];
            this.selectDependencias = [this.filterDependencias[0].codigo];
            this.selectVigencias = [this.arrVigencias[0].id];
            const tipos = [];
            this.arrTipos.forEach(function(e){tipos.push(e.codigo)});
            this.selectTipos = tipos;
        },
        selectItem:function(data){
            let cuenta = data.cuenta ? data.cuenta : data.codigo;
            if(this.selectTipoRango == 1){
                this.strCuentaInicial = cuenta;
            }else{
                this.strCuentaFinal = cuenta;
            }
            this.modalCuentasGastosPtto = false;
        },
        generar:async function(){
            let arrSeccionesOpciones = this.selectSecciones.map(function(e){return `'${e.split("-")[0]}'`})
            let arrDependenciasOpciones = this.selectDependencias.map(function(e){return `'${e.split("-")[0]}'`})
            let arrTiposOpciones = this.selectTipos.map(function(e){return `'${e.split("-")[0]}'`})
            let arrFuentesOpciones = this.selectFuentes.map(function(e){return `'${e.split("-")[0]}'`})
            let arrVigenciasOpciones = this.selectVigencias.map(function(e){return `'${e.split("-")[0]}'`})
            const formData = new FormData()
            formData.append("secciones",JSON.stringify(arrSeccionesOpciones))
            formData.append("dependencias",JSON.stringify(arrDependenciasOpciones))
            formData.append("tipos",JSON.stringify(arrTiposOpciones))
            formData.append("vigencias",JSON.stringify(arrVigenciasOpciones))
            formData.append("fuentes",JSON.stringify(arrFuentesOpciones))
            formData.append("clasificadores",JSON.stringify(this.selectClasificadores));
            formData.append("fecha_inicial",this.strFechaInicial)
            formData.append("fecha_final",this.strFechaFinal)
            formData.append("cuenta_inicial",this.strCuentaInicial)
            formData.append("cuenta_final",this.strCuentaFinal)
            formData.append("situacion",this.selectSituacion)
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/generar",{method:"POST",body:formData})
            const objData = await response.json()
            this.isLoading = false;
            this.arrExportData = objData.datos;
            this.$refs.tablaDatos.innerHTML = objData.html;
        },
        exportData:function(tipo){
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action = base_url+"/Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/excel";
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("data",JSON.stringify(this.arrExportData));
            addField("tipo",tipo);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
    computed:{
        filterRubros:function(){
            return filterArray(this.arrData,this.strBuscar);
        },
        filterDependencias:function(){
            const dependencias = [];
            const secciones = this.selectSecciones;
            const result = this.arrDependencias.filter(function(e){
                return secciones.filter(function(s){return s == e.unidad; }).length > 0
            })
            result.forEach(e => { dependencias.push(e.codigo) });
            return result;
        }
    }
}
Vue.createApp(app).mount("#myapp");
