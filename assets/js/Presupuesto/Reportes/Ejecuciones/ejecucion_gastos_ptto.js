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
            modalRubrosGastos:false,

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
            this.modalRubrosGastos = false;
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
            this.$refs.tablaDatos.innerHTML = objData.html;
        },
        exportData:function(tipo){
            const selectSecciones = this.selectSecciones;
            const selectDependencias = this.selectDependencias;
            const selectTipos = this.selectTipos;
            const selectVigencias = this.selectVigencias;
            const selectClasificadores = this.selectClasificadores;
            let arrSecciones = this.arrSecciones.filter(function(e){ 
                e.seleccionado = e.codigo+" - "+e.nombre;
                return selectSecciones.filter(function(f){
                    return f == e.codigo;
                }).length > 0
            });
            let arrDependencias = this.arrDependencias.filter(function(e){ 
                e.seleccionado = e.codigo+" - "+e.nombre;
                return selectDependencias.filter(function(f){
                    return f == e.codigo;
                }).length > 0
            });
            let arrTipos = this.arrTipos.filter(function(e){ 
                e.seleccionado = e.codigo+" - "+e.nombre;
                return selectTipos.filter(function(f){
                    return f == e.codigo;
                }).length > 0
            });
            let arrVigencias = this.arrVigencias.filter(function(e){ 
                e.seleccionado = e.id+" - "+e.nombre;
                return selectVigencias.filter(function(f){
                    return f == e.id;
                }).length > 0
            });
            let arrClasificadores = this.arrClasificadores.filter(function(e){ 
                e.seleccionado = e.id+" - "+e.nombre;
                return selectClasificadores.filter(function(f){
                    return f == e.id;
                }).length > 0
            });
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action = base_url+"/presupuesto/reportes/ejecuciones/excel";
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            let arrSeccionesOpciones = this.selectSecciones.map(function(e){return `'${e.split("-")[0]}'`})
            let arrDependenciasOpciones = this.selectDependencias.map(function(e){return `'${e.split("-")[0]}'`})
            let arrTiposOpciones = this.selectTipos.map(function(e){return `'${e.split("-")[0]}'`})
            let arrFuentesOpciones = this.selectFuentes.map(function(e){return `'${e.split("-")[0]}'`})
            let arrVigenciasOpciones = this.selectVigencias.map(function(e){return `'${e.split("-")[0]}'`})

            addField("tipo",tipo);
            addField("fecha_inicial",this.strFechaInicial);
            addField("fecha_final",this.strFechaFinal);
            addField("situacion",this.selectSituacion);
            addField("secciones",JSON.stringify(arrSeccionesOpciones));
            addField("dependencias",JSON.stringify(arrDependenciasOpciones));
            addField("vigencias",JSON.stringify(arrVigenciasOpciones));
            addField("tipos",JSON.stringify(arrTiposOpciones));
            addField("clasificadores",JSON.stringify(this.selectClasificadores));
            addField("fuentes",JSON.stringify(arrFuentesOpciones));

            //Filtros con nombre
            addField("secciones_filtro",JSON.stringify(arrSecciones));
            addField("dependencias_filtro",JSON.stringify(arrDependencias));
            addField("vigencia_filtro",JSON.stringify(arrVigencias));
            addField("tipo_cuentas_filtro",JSON.stringify(arrTipos));
            addField("clasificadores_filtro",JSON.stringify(arrClasificadores));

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
