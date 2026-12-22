import MultiselectOption from "../../../Components/multiselect/multiselect_option.js";
import Multiselect from "../../../Components/multiselect/multiselect.js";
import Button from "../../../Components/button.js";
import {filterArray} from "../../../utils/arrays.js";
const app = {
    components:{
        "multiselect":Multiselect,
        "multiselect-option":MultiselectOption,
        "app-button":Button,
        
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
            arrDatosGraficas:{
            resumen:{},
            datosMensuales:[]},
            arrDatosPredictivos: {
            disponible: false,
            datosMensuales: [],
            datosProyectados: [],
            totalHistorico: 0,
            totalProyectado: 0,
            totalRecaudo:0
            },
            tiempoRespuesta: 0,
            //arrPres:[],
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
            const response = await fetch(base_url+"/Presupuesto/Reportes/Ejecuciones/EjecucionIngresosPtto/getDatos");
            const objData = await response.json();
            this.arrDependencias = objData.dependencias;
            this.arrFuentes = objData.fuentes;
            this.arrSecciones = objData.secciones;
            this.arrClasificadores = objData.clasificadores;
            this.selectSecciones = [this.arrSecciones[0].codigo];
            this.selectDependencias = [this.filterDependencias[0].codigo];
            this.selectVigencias = [this.arrVigencias[0].id];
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
            const tiempoInicio=performance.now();
            const response = await fetch(base_url+"/Presupuesto/Reportes/Ejecuciones/EjecucionIngresosPtto/generar",{method:"POST",body:formData})
            const objData = await response.json()
            const tiempoFin=performance.now();
            this.tiempoRespuesta = Number(
                ((tiempoFin - tiempoInicio) / 1000).toFixed(2)
            );
            this.isLoading = false;
            this.arrExportData = objData.datos;
            this.arrDatosGraficas = objData.datos.graficas;
            this.arrDatosPredictivos=objData.datos.graficas_predictivas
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
            form.action = base_url+"/presupuesto/reportes/ejecuciones/ingresos-general-excel";
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("data",JSON.stringify(this.arrExportData));
            addField("tipo",tipo);
            addField("fecha_inicial",this.strFechaInicial);
            addField("fecha_final",this.strFechaFinal);
            addField("situacion",this.selectSituacion);
            addField("secciones",JSON.stringify(arrSecciones));
            addField("dependencias",JSON.stringify(arrDependencias));
            addField("vigencia",JSON.stringify(arrVigencias));
            addField("tipo_cuentas",JSON.stringify(arrTipos));
            addField("clasificadores",JSON.stringify(arrClasificadores));

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        showTab:function(tab){
            let tabs = this.$refs.tabla.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("opciones-tarjeta__opcion--activa");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("opciones-tarjeta__opcion--activa");
            tabsContent[tab-1].classList.add("active")
        },
        
        formatonumero: function(valor){
         return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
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



const vueApp = Vue.createApp(app); 


vueApp.component('line-chart9', {
    props: ['datos'],

    template: `
        <div style="height:400px; width:95%;">
            <canvas ref="canvas"></canvas>
        </div>
    `,

    data() {
        return {
            chart: null
        };
    },

    watch: {
        datos: {
            handler() {
                if (
                    this.datos &&
                    this.datos.disponible &&
                    this.datos.datosMensuales
                ) {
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

            const historicos = this.datos.datosMensuales || [];
            const proyectados = this.datos.datosProyectados || [];

            
            const meses = [...historicos, ...proyectados];

            const nombresMeses = {
                January: "Enero",
                February: "Febrero",
                March: "Marzo",
                April: "Abril",
                May: "Mayo",
                June: "Junio",
                July: "Julio",
                August: "Agosto",
                September: "Septiembre",
                October: "Octubre",
                November: "Noviembre",
                December: "Diciembre"
            };

            const etiquetas = meses.map(mes =>
                nombresMeses[mes.nombre] || mes.nombre
            );

            
            const valoresHistoricos = [
                ...historicos.map(mes => Number(mes.valor)),
                ...Array(proyectados.length).fill(null)
            ];

     
            const valoresProyectados = [
                ...Array(Math.max(0, historicos.length - 1)).fill(null),
                ...(historicos.length > 0
                    ? [Number(historicos[historicos.length - 1].valor)]
                    : []),
                ...proyectados.map(mes => Number(mes.valor))
            ];

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'line',

                data: {
                    labels: etiquetas,

                    datasets: [
                        {
                            label: 'Recaudo histórico SGP',
                            data: valoresHistoricos,
                            borderColor: 'rgba(74, 146, 123, 0.89)',
                            backgroundColor: 'rgba(65, 146, 120, 0.15)',
                            fill: false,
                            lineTension: 0.2,
                            pointRadius: 4,
                            spanGaps: false
                        },
                        {
                            label: 'Recaudo proyectado SGP',
                            data: valoresProyectados,
                            borderColor: 'rgb(209, 169, 113)',
                            backgroundColor: 'rgba(209, 169, 113, 0.15)',
                            borderDash: [6, 4],
                            fill: false,
                            lineTension: 0.2,
                            pointRadius: 5,
                            spanGaps: false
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


vueApp.component('line-chart8', {

    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        };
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

            this.chart = new Chart(ctx, {
                type: 'bar',

                data: {
                    labels: this.datosMensuales.map(mes => mes.nombre),

                    datasets: [
                        {
                            label: "Recaudo",
                            data: this.datosMensuales.map(mes => mes.resumen.recaudo),
                            backgroundColor: "rgba(65, 146, 120,0.6)"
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
                        label: "Recaudo",
                        data: this.datosMensuales.map(mes => mes.resumen.recaudo),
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
    props: ['resumen'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        }
    },

    watch: {
        resumen: {
            handler() {
                if (this.resumen) {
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
                type: 'horizontalBar',

                data: {
                    labels: [
                        "Definitivo",
                        "Recaudo",
                        "Por recaudar"
                    ],

                    datasets: [{
                        label: "Valor",

                        data: [
                            this.resumen.definitivo,
                            this.resumen.recaudo,
                            this.resumen.saldo
                        ],

                        backgroundColor: [
                            "rgba(74, 144, 194,0.6)",
                            "rgba(65, 146, 120,0.6)",
                            "rgba(214, 184, 102,0.6)"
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

vueApp.component('line-chart5', {
    props: ['resumen'],  

    template: `
    <div style="height:400px;width:400px;">
        <canvas ref="canvas" width="400" height="400"></canvas>
    </div>`,

    data() {
        return {
            chart:null
        }
    },

    watch: {
        resumen: {
            handler() {
                if (this.resumen) {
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
        
            const totalRecaudado = Number(this.resumen.recaudo);
            const totalSaldo = Number(this.resumen.saldo);

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart=new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ["Recaudo", "Saldo por recaudar"],
                    datasets: [{
                        data: [totalRecaudado, totalSaldo ],
                        backgroundColor: ["rgb(65, 146, 120)", "rgb(214, 184, 102)"]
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

vueApp.component('line-chart4', {
    props: ['resumen'],  

    template: `
    <div style="height:400px;width:400px;">
        <canvas ref="canvas" width="400" height="400"></canvas>
    </div>`,

    data() {
        return {
            chart:null
        }
    },

    watch: {
        resumen: {
            handler() {
                if (this.resumen) {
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

            const totalPresupuestado = Number(this.resumen.definitivo);
            const totalRecaudado = Number(this.resumen.recaudo);

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart=new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: ["Definitivo Total", "Recaudo Total"],
                    datasets: [{
                        data: [totalPresupuestado, totalRecaudado],
                        backgroundColor: ["rgb(74, 144, 194)", "rgb(65, 146, 120)"]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: "Definitivo vs. Recaudo (en millones)",
                            font: {
                                size: 16
                            }
                        },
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
                    }
                }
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
                            label: "Definitivo",
                            data: this.datosMensuales.map(mes => mes.resumen.definitivo),
                            backgroundColor: "rgba(74, 144, 194,0.6)"
                        },
                        {
                            label: "Recaudo",
                            data: this.datosMensuales.map(mes => mes.resumen.recaudo),
                            backgroundColor: "rgba(65, 146, 120,0.6)"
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
                                size: 9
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
    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart:null
        };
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
                    label: "Definitivo",
                    data: this.datosMensuales.map(mes => mes.resumen.definitivo),
                    borderColor: "#4A90C2",
                    backgroundColor: "rgba(54, 162, 235, 0.2)",
                    fill: false
                },
                {
                    label: "Recaudo",
                    data: this.datosMensuales.map(mes => mes.resumen.recaudo),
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

vueApp.mount("#myapp");

