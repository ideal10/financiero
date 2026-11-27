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
            arrGastos: null,
            arrFuentesGraficas: null,
            arrDatosMensuales:[],
            arrSectoresGraficas:[],
            arrDatosPredictivos:[],
            arrDatosAgotamiento:[],
            arrGraficasPredictivas:[],
            arrIndicadorTraslado: [],
            arrPrediccionRetrasosPagos: [],
            arrEscenariosReduccionRecaudo: [],
            arrEscenariosAumentoRecaudo: [],
            arrIndicadorAnomalias:[],
            arrPagosPendientes:[],
            arrDisponibilidadProyectada:[],
            arrMesesCriticos:[],
            sectorSeleccionado:null,
            tiempoRespuesta:0,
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
            const tiempoInicio=performance.now();
            const response = await fetch(base_url+"/Presupuesto/Reportes/Ejecuciones/EjecucionGastosPtto/generar",{method:"POST",body:formData})
            const objData = await response.json()
            const tiempoFin=performance.now();
            this.tiempoRespuesta = Number(
                ((tiempoFin - tiempoInicio) / 1000).toFixed(2)
            );
            this.isLoading = false;
            this.arrDatosMensuales = objData.datos.graficas.datosMensuales;
            this.arrGastos = objData.datos.graficas.gastos;
            this.arrFuentesGraficas = objData.datos.graficas.DatosFuentes;
            this.arrGraficasPredictivas = objData.datos.graficas.predictivas;
            this.arrDatosAgotamiento = objData.datos.graficas.agotamiento;
            this.arrDatosPredictivos=objData.datos.datos_predictivos;
            this.arrIndicadorTraslado = objData.datos.graficas.indicador_traslado;
            this.arrPrediccionRetrasosPagos = objData.datos.prediccion_retrasos_pagos;
            this.arrEscenariosReduccionRecaudo = objData.datos.escenarios_reduccion_recaudo;
            this.arrEscenariosAumentoRecaudo = objData.datos.escenarios_aumento_recaudo;
            this.arrIndicadorAnomalias = objData.datos.indicador_anomalias;
            this.arrPagosPendientes = objData.datos.pagos_pendientes;
            this.arrDisponibilidadProyectada = objData.datos.disponibilidad_proyectada;
            this.arrMesesCriticos = objData.datos.meses_criticos;
            this.arrSectoresGraficas = objData.datos.datos[0].sectores;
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

        showTab:function(tab){
            let tabs = this.$refs.tabla.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("active");
            tabsContent[tab-1].classList.add("active")
        },

        seleccionarSector:function(sector, tab){
            this.sectorSeleccionado=sector;
            this.showTab(tab);
        },

        formatonumero: function(valor){
         return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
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
        },

        totalNecesitaTraslado() {
            return this.arrIndicadorTraslado.filter(
                cuenta => cuenta.necesidad === 'Necesita traslado'
            ).length;
        },
        totalPosibleTraslado() {
            return this.arrIndicadorTraslado.filter(
                cuenta => cuenta.necesidad === 'Posiblemente necesita traslado'
            ).length;
        }
        
    }
}

const vueApp = Vue.createApp(app); 



vueApp.component('line-chart20', {
    props: ['datos'],

    data() {
        return {
            chart: null
        };
    },

    mounted() {
        this.crearGrafica();
    },

    watch: {
        datos: {
            handler() {
                this.crearGrafica();
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (!this.datos || this.datos.length === 0) return;

            if (this.chart) {
                this.chart.destroy();
            }

            const historicos = this.datos.filter(d => d.tipo === 'Historico');
            const ultimoHistorico = historicos.length - 1;

            const labels = this.datos.map(d => d.nombre_mes);

            const crearDatos = (campo) => {

                const historico = this.datos.map(d =>
                    d.tipo === 'Historico' ? Number(d[campo]) : null
                );

                const proyectado = this.datos.map((d, i) => {
                    if (i < ultimoHistorico) return null;

                    return Number(d[campo]);
                });

                return { historico, proyectado };
            };

            const compromisos = crearDatos('compromisos');
            const obligaciones = crearDatos('obligaciones');
            const pagos = crearDatos('pagos');

            const datasets = [
                {
                    label: 'Compromisos históricos',
                    data: compromisos.historico,
                    borderColor: '#d6b866',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: '#d6b866',
                    fill: false,
                    spanGaps: false,
                    lineTension: 0.3
                },
                {
                    label: 'Compromisos proyectados',
                    data: compromisos.proyectado,
                    borderColor: '#d6b866',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    borderDash: [6, 5],
                    pointRadius: 3,
                    pointBackgroundColor: '#d6b866',
                    fill: false,
                    spanGaps: false,
                    lineTension: 0.3
                },
                {
                    label: 'Obligaciones históricas',
                    data: obligaciones.historico,
                    borderColor: '#419278',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: '#419278',
                    fill: false,
                    spanGaps: false,
                    lineTension: 0.3
                },
                {
                    label: 'Obligaciones proyectadas',
                    data: obligaciones.proyectado,
                    borderColor: '#419278',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    borderDash: [6, 5],
                    pointRadius: 3,
                    pointBackgroundColor: '#419278',
                    fill: false,
                    spanGaps: false,
                    lineTension: 0.3
                },
                {
                    label: 'Pagos históricos',
                    data: pagos.historico,
                    borderColor: '#A24401',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: '#A24401',
                    fill: false,
                    spanGaps: false,
                    lineTension: 0.3
                },
                {
                    label: 'Pagos proyectados',
                    data: pagos.proyectado,
                    borderColor: '#A24401',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    borderDash: [6, 5],
                    pointRadius: 3,
                    pointBackgroundColor: '#A24401',
                    fill: false,
                    spanGaps: false,
                    lineTension: 0.3
                }
            ];

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    legend: {
                        position: 'bottom'
                    },

                    plugins: {
                        datalabels: {
                            display: false
                        }
                    },

                    tooltips: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(tooltipItem, data) {

                                const valor = Number(tooltipItem.yLabel);

                                return data.datasets[tooltipItem.datasetIndex].label +
                                    ': $' + valor.toLocaleString('es-CO', {
                                        maximumFractionDigits: 0
                                    });
                            }
                        }
                    },

                    hover: {
                        mode: 'nearest',
                        intersect: false
                    },

                    scales: {
                        xAxes: [{
                            scaleLabel: {
                                display: true,
                                labelString: 'Meses'
                            }
                        }],

                        yAxes: [{
                            ticks: {
                                beginAtZero: true,
                                callback: function(valor) {
                                    return '$' + (valor / 1000000000).toFixed(1) + ' mil M';
                                }
                            },
                            scaleLabel: {
                                display: true,
                                labelString: 'Valor en pesos'
                            }
                        }]
                    }
                }
            });
        }
    },

    template: `
        <div style="position: relative; height: 400px; width: 100%;">
            <canvas ref="canvas"></canvas>
        </div>
    `
});



vueApp.component('line-chart19', {
    props: {
        datosAnomalias: {
            type: Array,
            default: () => []
        }
    },

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',
    data() {
        return {
            chart: null
        };
    },

    mounted() {
        this.crearGrafica();
    },

    watch: {
        datosAnomalias: {
            handler() {
                this.crearGrafica();
            },
            deep: true
        }
    },

    beforeUnmount() {
        if (this.chart) {
            this.chart.destroy();
        }
    },

    methods: {
        crearGrafica() {
            if (this.chart) {
                this.chart.destroy();
            }

            if (!this.datosAnomalias.length) return;

            const ctx = this.$refs.canvas.getContext('2d');

            const datos = [...this.datosAnomalias].sort(
                (a, b) => Math.abs(b.z_score) - Math.abs(a.z_score)
            );

            const etiquetas = datos.map(item =>
                item.nombre + ' - ' + item.tipo + ' - ' + item.nombre_mes
            );

            const valores = datos.map(item => Number(item.z_score));

            const colores = valores.map(valor =>
                valor >= 0 ? '#dc3545' : '#3498db'
            );

            this.chart = new Chart(ctx, {
                type: 'horizontalBar',

                data: {
                    labels: etiquetas,
                    datasets: [{
                        label: 'Valor Z-Score',
                        data: valores,
                        backgroundColor: colores.map(color =>
                            color + '55'
                        ),
                        borderColor: colores,
                        borderWidth: 2,
                        barPercentage: 0.75,
                        categoryPercentage: 0.85
                    }]
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    legend: {
                        display: false
                    },

                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem) {
                                return 'Z-Score: ' + tooltipItem.xLabel;
                            },

                            afterLabel: function(tooltipItem) {
                                const item = datos[tooltipItem.index];

                                return [
                                    'Fuente: ' + item.nombre,
                                    'Código: ' + item.codigo,
                                    'Movimiento: ' + item.tipo,
                                    'Mes: ' + item.nombre_mes,
                                    'Clasificación: ' + item.clasificacion
                                ];
                            }
                        }
                    },

                    scales: {
                        xAxes: [{
                            scaleLabel: {
                                display: true,
                                labelString: 'Valor Z-Score'
                            },

                            ticks: {
                                beginAtZero: true
                            },

                            gridLines: {
                                zeroLineColor: '#555',
                                zeroLineWidth: 2
                            }
                        }],

                        yAxes: [{
                            ticks: {
                                autoSkip: false,
                                fontSize: 12
                            }
                        }]
                    },

                    annotation: {
                        annotations: [
                            {
                                type: 'line',
                                mode: 'vertical',
                                scaleID: 'x-axis-0',
                                value: 2.5,
                                borderColor: '#d6b866',
                                borderWidth: 2,
                                borderDash: [6, 4]
                            },
                            {
                                type: 'line',
                                mode: 'vertical',
                                scaleID: 'x-axis-0',
                                value: -2.5,
                                borderColor: '#d6b866',
                                borderWidth: 2,
                                borderDash: [6, 4]
                            }
                        ]
                    },

                    plugins: {
                        datalabels: {
                            display: false
                        }
                    }
                },

                plugins: [ChartDataLabels]
            });
        }
    },
    template: `
        <div style="position: relative; height: 850px; width: 100%;">
            <canvas ref="canvas"></canvas>
        </div>
    `

   
});


vueApp.component('line-chart18', {
    props: ['datosEscenarios'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart: null
        }
    },

    watch: {
        datosEscenarios: {
            handler() {
                if (this.datosEscenarios.length > 0) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }

            const datosEscenarios = this.datosEscenarios;
            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'line',

                data: {
                    labels: datosEscenarios.map(fuente => fuente.codigo),

                    datasets: [
                        {
                            label: 'Balance actual',
                            data: datosEscenarios.map(fuente => fuente.balance_actual),
                            borderColor: 'rgb(74, 144, 194)',
                            backgroundColor: 'rgba(74, 144, 194, 0.2)',
                            fill: false
                        },
                        {
                            label: 'Aumento del 5 %',
                            data: datosEscenarios.map(fuente => fuente.aumento_5),
                            borderColor: 'rgb(65, 146, 120)',
                            backgroundColor: 'rgba(65, 146, 120, 0.2)',
                            fill: false
                        },
                        {
                            label: 'Aumento del 10 %',
                            data: datosEscenarios.map(fuente => fuente.aumento_10),
                            borderColor: 'rgb(214, 184, 102)',
                            backgroundColor: 'rgba(214, 184, 102, 0.2)',
                            fill: false
                        },
                        {
                            label: 'Aumento del 15 %',
                            data: datosEscenarios.map(fuente => fuente.aumento_15),
                            borderColor: 'rgb(162, 68, 1)',
                            backgroundColor: 'rgba(162, 68, 1, 0.2)',
                            fill: false
                        }
                    ]
                },

                options: {
                    plugins: {
                        datalabels: {
                            display: false
                        }
                    },

                    tooltips: {
                        mode: 'index',
                        intersect: false,

                        callbacks: {
                            title: function(tooltipItems) {
                                const fuente = datosEscenarios[tooltipItems[0].index];
                                return fuente.codigo;
                            },

                            label: function(tooltipItem, data) {
                                const valor = tooltipItem.yLabel;

                                return data.datasets[tooltipItem.datasetIndex].label +
                                    ': $ ' + Number(valor).toLocaleString('es-CO');
                            }

                          
                        }
                    },

                    scales: {
                        yAxes: [{
                            ticks: {
                                callback: function(value) {
                                    return '$ ' + Number(value).toLocaleString('es-CO');
                                },
                                fontSize: 10
                            },
                            scaleLabel: {
                                display: true,
                                labelString: 'Balance después de compromisos ($)',
                                fontSize: 14
                            }
                        }]
                    }
                },

                plugins: [ChartDataLabels]
            });
        }
    }
});


vueApp.component('line-chart17', {
    props: ['datosEscenarios'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart: null
        }
    },

    watch: {
        datosEscenarios: {
            handler() {
                if (this.datosEscenarios.length > 0) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }

            const datosEscenarios = this.datosEscenarios;
            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'line',

                data: {
                    labels: datosEscenarios.map(fuente => fuente.codigo),

                    datasets: [
                        {
                            label: 'Balance actual',
                            data: datosEscenarios.map(fuente => fuente.balance_actual),
                            borderColor: 'rgb(74, 144, 194)',
                            backgroundColor: 'rgba(74, 144, 194, 0.2)',
                            fill: false
                        },
                        {
                            label: 'Reducción del 5 %',
                            data: datosEscenarios.map(fuente => fuente.reduccion_5),
                            borderColor: 'rgb(65, 146, 120)',
                            backgroundColor: 'rgba(65, 146, 120, 0.2)',
                            fill: false
                        },
                        {
                            label: 'Reducción del 10 %',
                            data: datosEscenarios.map(fuente => fuente.reduccion_10),
                            borderColor: 'rgb(214, 184, 102)',
                            backgroundColor: 'rgba(214, 184, 102, 0.2)',
                            fill: false
                        },
                        {
                            label: 'Reducción del 15 %',
                            data: datosEscenarios.map(fuente => fuente.reduccion_15),
                            borderColor: 'rgb(162, 68, 1)',
                            backgroundColor: 'rgba(162, 68, 1, 0.2)',
                            fill: false
                        }
                    ]
                },

                options: {
                    plugins: {
                        datalabels: {
                            display: false
                        }
                    },

                    tooltips: {
                        mode: 'index',
                        intersect: false,

                        callbacks: {
                            title: function(tooltipItems) {
                                const fuente = datosEscenarios[tooltipItems[0].index];
                                return fuente.codigo;
                            },

                            label: function(tooltipItem, data) {
                                const valor = tooltipItem.yLabel;

                                return data.datasets[tooltipItem.datasetIndex].label +
                                    ': $ ' + Number(valor).toLocaleString('es-CO');
                            }

                           
                        }
                    },

                    scales: {
                        yAxes: [{
                            ticks: {
                                callback: function(value) {
                                    return '$ ' + Number(value).toLocaleString('es-CO');
                                },
                                fontSize: 10
                            },
                            scaleLabel: {
                                display: true,
                                labelString: 'Balance después de compromisos ($)',
                                fontSize: 14
                            }
                        }]
                    }
                }
            });
        }
    }
});


vueApp.component('line-chart16', {
    props: ['datos'],

    template: `
        <div style="height:350px; width:100%;">
            <canvas ref="canvas"></canvas>
        </div>
    `,

    data() {
        return {
            chart: null
        }
    },

    watch: {
        datos: {
            handler() {
                this.crearGrafica();
            },
            deep: true
        }
    },

    mounted() {
        this.crearGrafica();
    },

    beforeUnmount() {
        if (this.chart) {
            this.chart.destroy();
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }

            const fuentes = this.datos || [];

            if (fuentes.length === 0) {
                return;
            }

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'horizontalBar',

                data: {
                    labels: fuentes.map(fuente => fuente.codigo),

                    datasets: [{
                        label: 'Brecha estimada',
                        data: fuentes.map(fuente => Number(fuente.brecha)),
                        backgroundColor: fuentes.map(fuente =>
                            Number(fuente.brecha) < 0
                                ? 'rgba(192, 75, 75, 0.7)'
                                : 'rgba(74, 146, 123, 0.7)'
                        ),
                        borderColor: fuentes.map(fuente =>
                            Number(fuente.brecha) < 0
                                ? 'rgb(192, 75, 75)'
                                : 'rgb(74, 146, 123)'
                        ),
                        borderWidth: 1
                    }]
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    legend: {
                        display: false
                    },

                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: function(context) {
                                return Number(context.dataset.data[context.dataIndex]) < 0
                                    ? 'left'
                                    : 'right';
                            },
                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 1
                                }) + ' mill.';
                            },
                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 9
                            }
                        }
                    },

                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem) {
                                const fuente = fuentes[tooltipItem.index];

                                return [
                                    'Brecha: $ ' + Number(fuente.brecha).toLocaleString('es-CO'),
                                    'Recaudo estimado: $ ' + Number(fuente.recaudo_estimado).toLocaleString('es-CO'),
                                    'Compromisos estimados: $ ' + Number(fuente.compromiso_estimado).toLocaleString('es-CO'),
                                    'Riesgo: ' + fuente.riesgo
                                ];
                            }
                        }
                    },

                    scales: {
                        xAxes: [{
                            ticks: {
                                callback: function(value) {
                                    return '$ ' + (value / 1000000).toLocaleString('es-CO');
                                },
                                fontSize: 10
                            },
                            scaleLabel: {
                                display: true,
                                labelString: 'Brecha en millones ($)'
                            }
                        }],

                        yAxes: [{
                            ticks: {
                                fontSize: 10
                            }
                        }]
                    }
                },

                plugins: [ChartDataLabels]
            });
        }
    }
});


vueApp.component('line-chart15', {
    props: ['datosAgotamiento'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart: null
        }
    },

    watch: {
        datosAgotamiento: {
            handler() {
                this.crearGrafica();
            },
            deep: true
        }
    },

    mounted() {
        this.crearGrafica();
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }

            const datos = this.datosAgotamiento.filter(item =>
            item.disponible &&
            item.fecha_agotamiento &&
            item.fecha_agotamiento <= '2026-12-31'
        );

            if (datos.length === 0) {
                return;
            }

            const meses = [
                'Ene', 'Feb', 'Mar', 'Abr',
                'May', 'Jun', 'Jul', 'Ago',
                'Sep', 'Oct', 'Nov', 'Dic'
            ];

            const puntos = datos.map((item, index) => {

                const partes = item.fecha_agotamiento.split('-');

                const año = Number(partes[0]);
                const mes = Number(partes[1]);

                return {
                    x: año * 12 + mes - 1,
                    y: index,
                    fuente: item.nombre,
                    codigo: item.codigo,
                    fecha: partes[2] + '/' + partes[1] + '/' + partes[0],
                    saldo: item.saldo_disponible
                };
            });

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'scatter',

                data: {
                    datasets: [{
                        label: 'Fecha estimada de agotamiento',
                        data: puntos,
                        backgroundColor: 'rgb(74, 146, 123)',
                        borderColor: 'rgb(74, 146, 123)',
                        pointRadius: 6,
                        pointHoverRadius: 9
                    }]
                },

                options: {
                    plugins: {
                        datalabels: {
                            display: true,
                            formatter: function(value) {
                                return value.fecha;
                            },
                            color: '#333',
                            font: {
                                size: 10,
                                weight: 'bold'
                            },
                            align: 'top',
                            anchor: 'end'
                        }
                    },

                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem, data) {

                                const punto = data.datasets[
                                    tooltipItem.datasetIndex
                                ].data[tooltipItem.index];

                                return [
                                    punto.codigo + ' - ' + punto.fuente,
                                    'Fecha estimada: ' + punto.fecha,
                                    'Saldo disponible: $ ' +
                                        Number(punto.saldo).toLocaleString('es-CO')
                                ];
                            }
                        }
                    },

                    scales: {
                        xAxes: [{
                            type: 'linear',

                            scaleLabel: {
                                display: true,
                                labelString: 'Mes estimado de agotamiento'
                            },

                            ticks: {
                                callback: function(value) {
                                    const año = Math.floor(value / 12);
                                    const mes = value % 12;

                                    return meses[mes] + ' ' + año;
                                },

                                stepSize: 1
                            }
                        }],

                        yAxes: [{
                            ticks: {
                                min: -0.5,
                                max: datos.length - 0.5,
                                stepSize: 1,

                                callback: function(value) {
                                    return datos[value]
                                        ? datos[value].codigo
                                        : '';
                                }
                            },

                            scaleLabel: {
                                display: true,
                                labelString: 'Fuentes presupuestales'
                            }
                        }]
                    }
                }
            });
        }
    }
});

vueApp.component('line-chart-sector', {
    props: ['sector'],

    template: `
    <div style="height:400px;width:1000px;">
        <canvas ref="canvas" width="1000" height="400"></canvas>
    </div>`,

    data() {
        return {
            chart: null
        };
    },

    mounted() {
        this.crearGrafica();
    },


    watch: {
        sector() {
            this.crearGrafica();
        }
    },


    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
                this.chart=null;
            }

            if (!this.sector) {
                return;
            }

            const sector = this.sector;
            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'bar',

                data: {
                    labels: [sector.nombre],

                    datasets: [
                        {
                            label: "Definitivo",
                            data: [Number(sector.definitivo) || 0],
                            backgroundColor: "rgba(74, 144, 194, 0.6)"
                        },
                        {
                            label: "Compromisos",
                            data: [Number(sector.compromisos) || 0],
                            backgroundColor: "rgba(214, 184, 102, 0.6)"
                        },
                        {
                            label: "Obligaciones",
                            data: [Number(sector.obligacion) || 0],
                            backgroundColor: "rgba(65, 146, 120, 0.6)"
                        },
                        {
                            label: "Pagos",
                            data:  [Number(sector.pagos) || 0],
                            backgroundColor: "rgba(162, 68, 1, 0.6)"
                        }
                    ]
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    plugins: {
                        datalabels: {
                            display: false
                        }
                    },

                    tooltips: {
                        enabled: true,
                        mode: 'index',
                        intersect: false,

                        callbacks: {
                            label: function(tooltipItem, data) {
                                const dataset = data.datasets[tooltipItem.datasetIndex];
                                const valor = dataset.data[tooltipItem.index];

                                return dataset.label + ': $ ' +
                                    Number(valor).toLocaleString('es-CO');
                            }
                        }
                    },

                    scales: {
                        yAxes: [{
                            ticks: {
                                beginAtZero: true,
                                callback: function(value) {
                                    return '$ ' + Number(value).toLocaleString('es-CO');
                                }
                            },
                            scaleLabel: {
                                display: true,
                                labelString: 'Valor en pesos ($)'
                            }
                        }],

                        xAxes: [{
                            ticks: {
                                autoSkip: false,
                                maxRotation: 60,
                                minRotation: 45,
                                fontSize: 10
                            }
                        }]
                    }
                }
            });
        }
    }
});

vueApp.component('line-chart14', {
    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        }
    },

    watch: {
        datosMensuales: {
            handler() {
                if (this.datosMensuales.length > 0) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart =new Chart(ctx, {
                type: 'bar',

                data: {
                    labels: this.datosMensuales.map(mes => mes.nombre),

                    datasets: [
                        {
                            label: "Adiciones",
                            data: this.datosMensuales.map(mes => mes.gastos.adicion),
                            backgroundColor: "rgba(78, 142, 134, 0.6)"
                        },
                        {
                            label: "Reducciones",
                            data: this.datosMensuales.map(mes => mes.gastos.reduccion),
                            backgroundColor: "rgba(146, 76, 65, 0.6)"
                        },
                        
                    ]
                },

                options: {
                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 0
                                });
                            },
                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 8
                            }
                        }
                    },

                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem, data) {

                                const value = data.datasets[tooltipItem.datasetIndex]
                                    .data[tooltipItem.index];

                                return '$ ' + Number(value).toLocaleString('es-CO');
                            }
                        }
                    },

                    scales: {
                        yAxes: [{
                            ticks: {
                                callback: function(value) {
                                    return '$ ' + value.toLocaleString();
                                },
                                beginAtZero: true,
                                fontSize: 10
                            },
                            scaleLabel: {
                                display: true,
                                labelString: 'Valor en millones ($)',
                                fontSize: 14
                            }
                        }]
                    }
                }
            });
        }
    }
});

vueApp.component('line-chart13', {
    props: ['gastos'],  

    template: `
    <div style="height:400px;width:400px;">
        <canvas ref="canvas" width="400" height="400"></canvas>
    </div>`,

    data() {
        return {
            chart:null,
        }
    },

    watch: {
       gastos: {
            handler() {
                if (this.gastos) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },


    methods: {

        crearGrafica() {
            
            if (this.chart) {
                this.chart.destroy();
            }

            const definitivo = Number(this.gastos.definitivo);
            const totalObligaciones= Number(this.gastos.obligacion);
            const totalCompromisos = Number(this.gastos.compromisos_actual);
            const compromisosPorEjecutar = totalCompromisos - totalObligaciones;


            const ctx = this.$refs.canvas.getContext('2d');

            this.chart=new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ["Compromisos por ejecutar (Reserva)", "Definitivo"],
                    datasets: [{
                        data: [compromisosPorEjecutar,definitivo],
                        backgroundColor: ["rgb(63, 107, 140)", "rgba(74, 144, 194,0.6)"]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },

                        datalabels: {
                            formatter: (value, context) => {
                                const data = context.chart.data.datasets[0].data;

                                const total = data.reduce((a, b) => a + b, 0);

                                return ((value / total) * 100).toFixed(1) + '%';
                            },

                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 16
                            }
                        }
                    },

                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem, data) {

                                const value = data.datasets[tooltipItem.datasetIndex]
                                    .data[tooltipItem.index];

                                return '$ ' + Number(value).toLocaleString('es-CO');
                            }
                        }
                    }
                }
            });

        }

    
      
    }
});

vueApp.component('line-chart12', {
    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        }
    },

    watch: {
        datosMensuales: {
            handler() {
                if (this.datosMensuales.length > 0) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }

            let totalCompromisos = 0;
            let totalObligaciones = 0;
            let totalPagos = 0;

            const compromisosAcumulados = [];
            const obligacionesAcumuladas = [];
            const pagosAcumulados = [];

            this.datosMensuales.forEach(mes => {
                totalCompromisos += Number(mes.gastos.compromisos);
                totalObligaciones += Number(mes.gastos.obligacion);
                totalPagos += Number(mes.gastos.pagos);

                compromisosAcumulados.push(totalCompromisos);
                obligacionesAcumuladas.push(totalObligaciones);
                pagosAcumulados.push(totalPagos);
            });

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'line',

                data: {
                    labels: this.datosMensuales.map(mes => mes.nombre),

                    datasets: [
                        {
                            label: "Pagos",
                            data: pagosAcumulados,
                            borderColor: "rgb(162, 68, 1)",
                            backgroundColor: "rgba(162, 68, 1,0.2)",
                            fill: true
                        }
                    ]
                },

                options: {
                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 0
                                });
                            },
                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 8
                            }
                        }
                    },

                    tooltips: {
                            callbacks: {
                                label: function(tooltipItem, data) {

                                    const value = data.datasets[tooltipItem.datasetIndex]
                                        .data[tooltipItem.index];

                                    return '$ ' + Number(value).toLocaleString('es-CO');
                                }
                            }
                        },

                    scales: {
                    yAxes: [{
                        ticks: {
                            callback: function(value) {
                                return '$ ' + value.toLocaleString(); // Formato con separadores de miles
                            },
                            beginAtZero: true,
                            fontSize: 10
                        },
                        scaleLabel: {
                            display: true,
                            labelString: 'Valor en millones ($)',
                            fontSize: 14
                        }
                    }]
                    }
                },
                plugins: [ChartDataLabels]
            });
        }
        
    }
});

vueApp.component('line-chart11', {
    props: ['sectores'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart: null
        };
    },

    

    watch: {
        sectores: {
            handler() {
                this.crearGrafica();
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }

            const sectores = this.sectores || [];
            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'line',

                data: {
                    labels: sectores.map(sector => sector.nombre),

                    datasets: [
                        {
                            label: "Definitivo",
                            data:  this.sectores.map(sector => Number(sector.definitivo) || 0),
                            borderColor: "rgb(74, 144, 194)",
                            backgroundColor: "rgba(74, 144, 194, 0.1)",
                            fill: false,
                            tension: 0.2,
                            pointRadius: 3
                        },
                        {
                            label: "Compromisos",
                            data:  this.sectores.map(sector => Number(sector.compromisos) || 0),
                            borderColor: "rgb(214, 184, 102)",
                            backgroundColor: "rgba(214, 184, 102, 0.1)",
                            fill: false,
                            tension: 0.2,
                            pointRadius: 3
                        },
                        {
                            label: "Obligaciones",
                            data:  this.sectores.map(sector => Number(sector.obligacion) || 0),
                            borderColor: "rgb(65, 146, 120)",
                            backgroundColor: "rgba(65, 146, 120, 0.1)",
                            fill: false,
                            tension: 0.2,
                            pointRadius: 3
                        },
                        {
                            label: "Pagos",
                            data:  this.sectores.map(sector => Number(sector.pagos) || 0),
                            borderColor: "rgb(162, 68, 1)",
                            backgroundColor: "rgba(162, 68, 1, 0.1)",
                            fill: false,
                            tension: 0.2,
                            pointRadius: 3
                        }
                    ]
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: false,

                    plugins: {
                        datalabels: {
                            display: false
                        }
                    },

                    tooltips: {
                        enabled: true,
                        mode: 'index',
                        intersect: false,

                        callbacks: {
                            label: function(tooltipItem, data) {
                                const dataset = data.datasets[tooltipItem.datasetIndex];
                                const valor = dataset.data[tooltipItem.index];

                                return dataset.label + ': $ ' +
                                    Number(valor).toLocaleString('es-CO');
                            }
                        }
                    },

                    scales: {
                        yAxes: [{
                            ticks: {
                                beginAtZero: true,
                                callback: function(value) {
                                    return '$ ' + Number(value).toLocaleString('es-CO');
                                }
                            },
                            scaleLabel: {
                                display: true,
                                labelString: 'Valor en pesos ($)'
                            }
                        }],

                        xAxes: [{
                            ticks: {
                                autoSkip: false,
                                maxRotation: 60,
                                minRotation: 45,
                                fontSize: 10
                            }
                        }]
                    }
                }
            });
        }
    }
});

vueApp.component('line-chart10', {
    props: ['sectores'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart: null
        };
    },

    watch: {
        sectores: {
            handler() {
                if (this.sectores && this.sectores.length > 0) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'bar',

                data: {
                    labels: this.sectores.map(sector => sector.nombre),

                    datasets: [
                        {
                            label: "Definitivo",
                            data: this.sectores.map(sector => Number(sector.definitivo) || 0),
                            backgroundColor: "rgba(74, 144, 194, 0.6)"
                        },
                        {
                            label: "Compromisos",
                            data: this.sectores.map(sector => Number(sector.compromisos) || 0),
                            backgroundColor: "rgba(214, 184, 102, 0.6)"
                        },
                        {
                            label: "Obligaciones",
                            data: this.sectores.map(sector => Number(sector.obligacion) || 0),
                            backgroundColor: "rgba(65, 146, 120, 0.6)"
                        },
                        {
                            label: "Pagos",
                            data: this.sectores.map(sector => Number(sector.pagos) || 0),
                            backgroundColor: "rgba(162, 68, 1, 0.6)"
                        }
                    ]
                },

                options: {
                    responsive: true,
 

                    plugins: {
                        datalabels: {
                            display: false 
                        }
                    },

                    tooltips: {
                        enabled: true,
                        mode: 'index',
                        intersect: false,

                        callbacks: {
                            label: function(tooltipItem, data) {
                                const dataset = data.datasets[tooltipItem.datasetIndex];
                                const valor = dataset.data[tooltipItem.index];

                                return dataset.label + ': $ ' +
                                    Number(valor).toLocaleString('es-CO');
                            }
                        }
                    },

                    legend: {
                        onClick: function(event, legendItem) {
                            const index = legendItem.datasetIndex;
                            const meta = this.chart.getDatasetMeta(index);

                            meta.hidden = meta.hidden === null
                                ? !this.chart.data.datasets[index].hidden
                                : null;

                            this.chart.update();
                        }
                    },

                    scales: {
                        yAxes: [{
                            ticks: {
                                beginAtZero: true,
                                callback: function(value) {
                                    return '$ ' + Number(value).toLocaleString('es-CO');
                                }
                            }
                        }],

                        xAxes: [{
                            ticks: {
                                autoSkip: false,
                                maxRotation: 60,
                                minRotation: 45,
                                fontSize: 10
                            }
                        }]
                    }
                }
            });
        }
    }
});

vueApp.component('line-chart9', {
    props: ['gastos'],  

    template: `
    <div style="height:400px;width:400px;">
        <canvas ref="canvas" width="400" height="400"></canvas>
    </div>`,

    data() {
        return {
            chart:null,

        }
    },

    watch: {
        gastos: {
            handler() {
                if (this.gastos) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },


    methods: {

        crearGrafica() {
            
            if (this.chart) {
                this.chart.destroy();
            }

            const definitivo = Number(this.gastos.definitivo);
            const totalObligaciones = Number(this.gastos.obligacion);
            const saldo = definitivo - totalObligaciones;

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart=new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ["Obligado", "Restante "],
                    datasets: [{
                        data: [totalObligaciones, saldo ],
                        backgroundColor: ["rgba(74, 144, 194,0.6)","rgb(65, 146, 120)"]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },

                        datalabels: {
                            formatter: (value, context) => {
                                const data = context.chart.data.datasets[0].data;

                                const total = data.reduce((a, b) => a + b, 0);

                                return ((value / total) * 100).toFixed(1) + '%';
                            },

                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 16
                            }
                        }
                    },

                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem, data) {

                                const value = data.datasets[tooltipItem.datasetIndex]
                                    .data[tooltipItem.index];

                                return '$ ' + Number(value).toLocaleString('es-CO');
                            }
                        }
                    }
                }
            });

        }

    
      
    }
});

vueApp.component('line-chart8', {
    props: ['gastos'],  

    template: `
    <div style="height:400px;width:400px;">
        <canvas ref="canvas" width="400" height="400"></canvas>
    </div>`,

    data() {
        return {
            chart:null,
        }
    },

    watch: {
       gastos: {
            handler() {
                if (this.gastos) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },


    methods: {

        crearGrafica() {
            
            if (this.chart) {
                this.chart.destroy();
            }
        
            const definitivo = Number(this.gastos.definitivo);
            const totalCompromisos = Number(this.gastos.compromisos_actual);
            const saldo = definitivo - totalCompromisos;


            const ctx = this.$refs.canvas.getContext('2d');

            this.chart=new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ["Comprometido", "Restante"],
                    datasets: [{
                        data: [totalCompromisos, saldo],
                        backgroundColor: ["rgb(214, 184, 102)", "rgba(74, 144, 194,0.6)"]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },

                        datalabels: {
                            formatter: (value, context) => {
                                const data = context.chart.data.datasets[0].data;

                                const total = data.reduce((a, b) => a + b, 0);

                                return ((value / total) * 100).toFixed(1) + '%';
                            },

                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 16
                            }
                        }
                    },

                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem, data) {

                                const value = data.datasets[tooltipItem.datasetIndex]
                                    .data[tooltipItem.index];

                                return '$ ' + Number(value).toLocaleString('es-CO');
                            }
                        }
                    }
                }
            });

        }

    
      
    }
});

vueApp.component('line-chart7', {
    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        }
    },

    watch: {
        datosMensuales: {
            handler() {
                if (this.datosMensuales.length > 0) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }
            
            const ctx = this.$refs.canvas.getContext('2d');
            this.chart=new Chart(ctx, {
                type: 'line',
                data: {
                    labels: this.datosMensuales.map(mes => mes.nombre),
                    datasets: [
                    
                    {
                        label: "Pagos",
                        data: this.datosMensuales.map(mes => mes.gastos.pagos),
                        borderColor: "rgb(162, 68, 1)",
                        backgroundColor: "rgba(162, 68, 1,0.2)",
                        fill: false
                    }
                    ]
                },
                options: {
                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 0
                                });
                            },
                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 8
                            }
                        }
                    },

                    tooltips: {
                            callbacks: {
                                label: function(tooltipItem, data) {

                                    const value = data.datasets[tooltipItem.datasetIndex]
                                        .data[tooltipItem.index];

                                    return '$ ' + Number(value).toLocaleString('es-CO');
                                }
                            }
                        },

                    scales: {
                    yAxes: [{
                        ticks: {
                            callback: function(value) {
                                return '$ ' + value.toLocaleString(); // Formato con separadores de miles
                            },
                            beginAtZero: true,
                            fontSize: 10
                        },
                        scaleLabel: {
                            display: true,
                            labelString: 'Valor en millones ($)',
                            fontSize: 14
                        }
                    }]
                    }
                },
                plugins: [ChartDataLabels]
            });
        }
        
    }
});

vueApp.component('line-chart6', {
    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        }
    },

    watch: {
        datosMensuales: {
            handler() {
                if (this.datosMensuales.length > 0) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }
            
            const ctx = this.$refs.canvas.getContext('2d');
            this.chart=new Chart(ctx, {
                type: 'line',
                data: {
                    labels: this.datosMensuales.map(mes => mes.nombre),
                    datasets: [
                    
                    {
                        label: "Obligaciones",
                        data: this.datosMensuales.map(mes => mes.gastos.obligacion),
                        borderColor: "rgb(65, 146, 120)",
                        backgroundColor: "rgba(65, 146, 120,0.2)",
                        fill: false
                    }
                    ]
                },
                options: {
                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 0
                                });
                            },
                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 8
                            }
                        }
                    },

                    tooltips: {
                            callbacks: {
                                label: function(tooltipItem, data) {

                                    const value = data.datasets[tooltipItem.datasetIndex]
                                        .data[tooltipItem.index];

                                    return '$ ' + Number(value).toLocaleString('es-CO');
                                }
                            }
                        },

                    scales: {
                    yAxes: [{
                        ticks: {
                            callback: function(value) {
                                return '$ ' + value.toLocaleString(); // Formato con separadores de miles
                            },
                            beginAtZero: true,
                            fontSize: 10
                        },
                        scaleLabel: {
                            display: true,
                            labelString: 'Valor en millones ($)',
                            fontSize: 14
                        }
                    }]
                    }
                },
                plugins: [ChartDataLabels]
            });
        }
        
    }
});

vueApp.component('line-chart5', {
    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        }
    },

    watch: {
        datosMensuales: {
            handler() {
                if (this.datosMensuales.length > 0) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }
            
            const ctx = this.$refs.canvas.getContext('2d');
            this.chart=new Chart(ctx, {
                type: 'line',
                data: {
                    labels: this.datosMensuales.map(mes => mes.nombre),
                    datasets: [
                    
                    {
                        label: "Compromisos",
                        data: this.datosMensuales.map(mes => mes.gastos.compromisos),
                        borderColor: "rgb(214, 184, 102)",
                        backgroundColor: "rgba(214, 184, 102,0.2)",
                        fill: false
                    }
                    ]
                },
                options: {
                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 0
                                });
                            },
                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 8
                            }
                        }
                    },

                    tooltips: {
                            callbacks: {
                                label: function(tooltipItem, data) {

                                    const value = data.datasets[tooltipItem.datasetIndex]
                                        .data[tooltipItem.index];

                                    return '$ ' + Number(value).toLocaleString('es-CO');
                                }
                            }
                        },

                    scales: {
                    yAxes: [{
                        ticks: {
                            callback: function(value) {
                                return '$ ' + value.toLocaleString(); // Formato con separadores de miles
                            },
                            beginAtZero: true,
                            fontSize: 10
                        },
                        scaleLabel: {
                            display: true,
                            labelString: 'Valor en millones ($)',
                            fontSize: 14
                        }
                    }]
                    }
                },
                plugins: [ChartDataLabels]
            });
        }
        
    }
});

vueApp.component('line-chart4', {
    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        }
    },

    watch: {
        datosMensuales: {
            handler() {
                if (this.datosMensuales.length > 0) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }

            let totalCompromisos = 0;
            let totalObligaciones = 0;
            let totalPagos = 0;

            const compromisosAcumulados = [];
            const obligacionesAcumuladas = [];
            const pagosAcumulados = [];

            this.datosMensuales.forEach(mes => {
                totalCompromisos += Number(mes.gastos.compromisos);
                totalObligaciones += Number(mes.gastos.obligacion);
                totalPagos += Number(mes.gastos.pagos);

                compromisosAcumulados.push(totalCompromisos);
                obligacionesAcumuladas.push(totalObligaciones);
                pagosAcumulados.push(totalPagos);
            });

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'line',

                data: {
                    labels: this.datosMensuales.map(mes => mes.nombre),

                    datasets: [
                        {
                            label: "Definitivo",
                            data: this.datosMensuales.map(mes => mes.gastos.definitivo),
                            borderColor: "rgb(74, 144, 194)",
                            backgroundColor: "rgba(74, 144, 194,0.2)",
                            fill: false
                        },
                        {
                            label: "Compromisos",
                            data:compromisosAcumulados ,
                            borderColor: "rgb(214, 184, 102)",
                            backgroundColor: "rgba(214, 184, 102,0.2)",
                            fill: false
                        },
                        {
                            label: "Obligaciones",
                            data: obligacionesAcumuladas,
                            borderColor: "rgb(65, 146, 120)",
                            backgroundColor: "rgba(65, 146, 120,0.2)",
                            fill: false
                        },
                        {
                            label: "Pagos",
                            data: pagosAcumulados,
                            borderColor: "rgb(162, 68, 1)",
                            backgroundColor: "rgba(162, 68, 1,0.2)",
                            fill: false
                        }
                    ]
                },

                options: {
                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 0
                                });
                            },
                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 8
                            }
                        }
                    },

                    tooltips: {
                            callbacks: {
                                label: function(tooltipItem, data) {

                                    const value = data.datasets[tooltipItem.datasetIndex]
                                        .data[tooltipItem.index];

                                    return '$ ' + Number(value).toLocaleString('es-CO');
                                }
                            }
                        },

                    scales: {
                    yAxes: [{
                        ticks: {
                            callback: function(value) {
                                return '$ ' + value.toLocaleString(); // Formato con separadores de miles
                            },
                            beginAtZero: true,
                            fontSize: 10
                        },
                        scaleLabel: {
                            display: true,
                            labelString: 'Valor en millones ($)',
                            fontSize: 14
                        }
                    }]
                    }
                },
                plugins: [ChartDataLabels]
            });
        }
        
    }
});

vueApp.component('line-chart3', {
    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        }
    },

    watch: {
        datosMensuales: {
            handler() {
                if (this.datosMensuales.length > 0) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart =new Chart(ctx, {
                type: 'bar',

                data: {
                    labels: this.datosMensuales.map(mes => mes.nombre),

                    datasets: [
                        {
                            label: "Compromisos",
                            data: this.datosMensuales.map(mes => mes.gastos.compromisos),
                            backgroundColor: "rgba(214, 184, 102,0.6)"
                        },
                        {
                            label: "Obligaciones",
                            data: this.datosMensuales.map(mes => mes.gastos.obligacion),
                            backgroundColor: "rgba(65, 146, 120,0.6)"
                        },
                        {
                            label: "Pagos",
                            data: this.datosMensuales.map(mes => mes.gastos.pagos),
                            backgroundColor: "rgba(162, 68, 1,0.6)"
                        }
                    ]
                },

                options: {
                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 0
                                });
                            },
                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 8
                            }
                        }
                    },

                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem, data) {

                                const value = data.datasets[tooltipItem.datasetIndex]
                                    .data[tooltipItem.index];

                                return '$ ' + Number(value).toLocaleString('es-CO');
                            }
                        }
                    },

                    scales: {
                        yAxes: [{
                            ticks: {
                                callback: function(value) {
                                    return '$ ' + value.toLocaleString();
                                },
                                beginAtZero: true,
                                fontSize: 10
                            },
                            scaleLabel: {
                                display: true,
                                labelString: 'Valor en millones ($)',
                                fontSize: 14
                            }
                        }]
                    }
                }
            });
        }
    }
});

vueApp.component('line-chart2', {
    props: ['gastos'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        }
    },

    watch: {
        gastos: {
            handler() {
                if (this.gastos) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    methods: {
        crearGrafica() {

            if (this.chart) {
                this.chart.destroy();
            }

            const totalCompromisos = Number(this.gastos.compromisos_actual);
            const totalObligaciones = Number(this.gastos.obligacion);
            const totalPagos = Number(this.gastos.pagos);


            const ctx = this.$refs.canvas.getContext('2d');

            this.chart=new Chart(ctx, {
                type: 'horizontalBar',

                data: {
                    labels: [
                        "Definitivo",
                        "Compromisos",
                        "Obligaciones",
                        "Pagos"
                    ],

                    datasets: [{
                        label: "Valor",

                        data: [
                            this.gastos.definitivo,
                            totalCompromisos,
                            totalObligaciones,
                            totalPagos
                        ],

                        backgroundColor: [
                            "rgba(74, 144, 194,0.6)",
                            "rgba(214, 184, 102,0.6)",
                            "rgba(65, 146, 120,0.6)",
                            "rgba(162, 68, 1,0.6)"
                        ]
                    }]
                },

                options: {

                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'right',

                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 0
                                });
                            },

                            color: '#000',

                            font: {
                                weight: 'bold',
                                size: 10
                            }
                        }
                    },

                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem, data) {

                                const value = data.datasets[tooltipItem.datasetIndex]
                                    .data[tooltipItem.index];

                                return '$ ' + Number(value).toLocaleString('es-CO');
                            }
                        }
                    },

                    scales: {

                        xAxes: [{
                            ticks: {
                                callback: function(value) {
                                    return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                        maximumFractionDigits: 0
                                    });
                                },

                                beginAtZero: true,
                                fontSize: 10
                            },

                            scaleLabel: {
                                display: true,
                                labelString: 'Valor en millones ($)',
                                fontSize: 14
                            }
                        }],

                        yAxes: [{
                            ticks: {
                                fontSize: 10
                            }
                        }]
                    }
                }
            });
        }
    }
});

vueApp.mount("#myapp");
