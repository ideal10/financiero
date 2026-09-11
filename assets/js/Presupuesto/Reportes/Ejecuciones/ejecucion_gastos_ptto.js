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
            selectSectores:[],
            selectProgramas:[],
            selectProductos:[],
            selectIndicadores:[],
            selectMetas:[],
            arrSectores:[],
            arrProgramas:[],
            arrProductos:[],
            arrIndicadores:[],
            arrMetas:[],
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
                {id:7,nombre:"Vigencias Expiradas"},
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
            this.isLoading = true;
            const response = await fetch(base_url+"/Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/getDatos");
            const objData = await response.json();
            this.isLoading = false;
            this.arrDependencias = objData.dependencias;
            this.arrTipos = objData.tipos;
            this.arrFuentes = objData.fuentes;
            this.arrSecciones = objData.secciones;
            this.arrSectores = objData.sectores;
            this.arrProgramas = objData.programas;
            this.arrProductos = objData.productos;
            this.arrIndicadores = objData.indicadores;
            this.arrMetas = objData.metas;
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
            let arrVigenciasOpciones = this.selectVigencias.map(function(e){return `'${String(e).split("-")[0]}'`})
            let arrSectoresOpciones = this.selectSectores.map(function(e){return `'${e.split("-")[0]}'`})
            let arrProgramasOpciones = this.selectProgramas.map(function(e){return `'${e.split("-")[0]}'`})
            let arrProductosOpciones = this.selectProductos.map(function(e){return `'${e.split("-")[0]}'`})
            let arrIndicadoresOpciones = this.selectIndicadores.map(function(e){return `'${e.split("-")[0]}'`})
            let arrMetasOpciones = this.selectMetas.map(function(e){return `'${e.split("-")[0]}'`})

            const formData = new FormData()
            formData.append("secciones",JSON.stringify(arrSeccionesOpciones))
            formData.append("dependencias",JSON.stringify(arrDependenciasOpciones))
            formData.append("tipos",JSON.stringify(arrTiposOpciones))
            formData.append("vigencias",JSON.stringify(arrVigenciasOpciones))
            formData.append("fuentes",JSON.stringify(arrFuentesOpciones))
            formData.append("clasificadores",JSON.stringify(this.selectClasificadores));
            formData.append("sectores",JSON.stringify(arrSectoresOpciones));
            formData.append("programas",JSON.stringify(arrProgramasOpciones));
            formData.append("productos",JSON.stringify(arrProductosOpciones));
            formData.append("indicadores",JSON.stringify(arrIndicadoresOpciones));
            formData.append("metas",JSON.stringify(arrMetasOpciones));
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
            let arrVigenciasOpciones = this.selectVigencias.map(function(e){return `'${String(e).split("-")[0]}'`})
            let arrSectoresOpciones = this.selectSectores.map(function(e){return `'${e.split("-")[0]}'`})
            let arrProgramasOpciones = this.selectProgramas.map(function(e){return `'${e.split("-")[0]}'`})
            let arrProductosOpciones = this.selectProductos.map(function(e){return `'${e.split("-")[0]}'`})
            let arrIndicadoresOpciones = this.selectIndicadores.map(function(e){return `'${e.split("-")[0]}'`})
            let arrMetasOpciones = this.selectMetas.map(function(e){return `'${e.split("-")[0]}'`})

            addField("tipo",tipo);
            addField("fecha_inicial",this.strFechaInicial);
            addField("fecha_final",this.strFechaFinal);
            addField("situacion",this.selectSituacion);
            addField("secciones",JSON.stringify(arrSeccionesOpciones));
            addField("sectores",JSON.stringify(arrSectoresOpciones));
            addField("programas",JSON.stringify(arrProgramasOpciones));
            addField("productos",JSON.stringify(arrProductosOpciones));
            addField("indicadores",JSON.stringify(arrIndicadoresOpciones));
            addField("metas",JSON.stringify(arrMetasOpciones));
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

        cleanFiltroInversion:function(tipo="sector"){
            if(tipo=="sector"){
                this.selectProgramas = [];
                this.selectProductos = [];
                this.selectIndicadores = [];
                this.selectMetas=[];
            }else if(tipo=="programas"){
                this.selectProductos = [];
                this.selectIndicadores = [];
                this.selectMetas=[];
            }else if(tipo=="productos"){
                this.selectIndicadores = [];
                this.selectMetas=[];
            }else if(tipo=="indicadores"){
                this.selectMetas=[];
            }
        }
    },
    computed:{
        flagInversion:function(){
            return this.selectTipos.includes("2.3");
        },

        filterProgramas:function(){
            const selected = this.selectSectores;
            const arrData = this.arrProgramas;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.sector){ filtro.push(det); }
                })
            });
            return filtro;
        },

        filterProductos:function(){
            const selected = this.selectProgramas;
            const arrData = this.arrProductos;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.programa){ filtro.push(det); }
                })
            });
            return filtro;
        },

        filterIndicadores:function(){
            const selected = this.selectProductos;
            const arrData = this.arrIndicadores;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.producto){ filtro.push(det); }
                })
            });
            return filtro;
        },

        filterMetas:function(){
            const selected = this.selectIndicadores;
            const arrData = this.arrMetas;
            const filtro = [];
            selected.forEach(function(data){
                arrData.forEach(function(det){
                    if(data == det.indicador){ filtro.push(det); }
                })
            });
            return filtro;
        },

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
