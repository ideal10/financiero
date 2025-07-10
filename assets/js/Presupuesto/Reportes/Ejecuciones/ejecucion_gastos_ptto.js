var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,

            //Variables
            strFechaInicial:new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal:new Date().toISOString().split("T")[0],
            selectSituacion:"",
            selectTipo:"",
            arrSecciones:[],
            arrTipos:[],
            arrDependencias:[],
            arrFuentes:[],
            arrAreas:[],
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
         getDatos:async function(){
            const response = await fetch(base_url+"/Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/getDatos");
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrTipos = objData.tipos;
            this.arrAreas = objData.areas;
            this.arrFuentes = objData.fuentes;
            this.arrSecciones = objData.secciones;
        },
        generar:async function(){
            const selectMultipleSecciones = document.querySelector("#selectMultipleSecciones")
            const selectMultipleDependencias = document.querySelector("#selectMultipleDependencias")
            const selectMultipleTipos = document.querySelector("#selectMultipleTipos")
            const selectMultipleVigencias = document.querySelector("#selectMultipleVigencias")
            const selectMultipleFuentes = document.querySelector("#selectMultipleFuentes")
            const selectMultipleAreas = document.querySelector("#selectMultipleAreas")
            let arrSeccionesOpciones = []
            let arrDependenciasOpciones = []
            let arrTiposOpciones = []
            let arrVigenciasOpciones = []
            let arrFuentesOpciones = []
            let arrAreasOpciones = [];
            if(selectMultipleSecciones.getAttribute("data-values")){
                arrSeccionesOpciones = selectMultipleSecciones.getAttribute("data-values").split(",")
                arrSeccionesOpciones = arrSeccionesOpciones.map(function(e){return `'${e.split("-")[0]}'`})
            }
            if(selectMultipleDependencias.getAttribute("data-values")){
                arrDependenciasOpciones = selectMultipleDependencias.getAttribute("data-values").split(",")
                arrDependenciasOpciones = arrDependenciasOpciones.map(function(e){return `'${e.split("-")[0]}'`})
            }
            if(selectMultipleTipos.getAttribute("data-values")){
                arrTiposOpciones = selectMultipleTipos.getAttribute("data-values").split(",")
                arrTiposOpciones = arrTiposOpciones.map(function(e){return `'${e.split("-")[0]}'`})
            }
            if(selectMultipleVigencias.getAttribute("data-values")){
                arrVigenciasOpciones = selectMultipleVigencias.getAttribute("data-values").split(",")
                arrVigenciasOpciones = arrVigenciasOpciones.map(function(e){return `'${e.split("-")[0]}'`})
            }
            if(selectMultipleFuentes.getAttribute("data-values")){
                arrFuentesOpciones = selectMultipleFuentes.getAttribute("data-values").split(",")
                arrFuentesOpciones = arrFuentesOpciones.map(function(e){return `'${e.split("-")[0]}'`})
            }
            if(selectMultipleAreas.getAttribute("data-values")){
                arrAreasOpciones = selectMultipleAreas.getAttribute("data-values").split(",")
                arrAreasOpciones = arrAreasOpciones.map(function(e){return `'${e.split("-")[0]}'`})
            }
            const formData = new FormData()
            formData.append("secciones",JSON.stringify(arrSeccionesOpciones))
            formData.append("dependencias",JSON.stringify(arrDependenciasOpciones))
            formData.append("tipos",JSON.stringify(arrTiposOpciones))
            formData.append("vigencias",JSON.stringify(arrVigenciasOpciones))
            formData.append("fuentes",JSON.stringify(arrFuentesOpciones))
            formData.append("areas",JSON.stringify(arrAreasOpciones))
            formData.append("fecha_inicial",this.strFechaInicial)
            formData.append("fecha_final",this.strFechaFinal)
            formData.append("situacion",this.selectSituacion)
            const response = await fetch(base_url+"/Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/generar",{method:"POST",body:formData})
            const objData = await response.json()
            console.log(objData)
            this.$refs.tablaDatos.innerHTML = objData.html;
        }
    },
})
