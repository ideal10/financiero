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
            arrDatosCDP:[],
            totalCDP:0,
            valorTotalCDP:0,
            arrTendenciaCDP:[],
            tiempoRespuesta:0,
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
            const tiempoInicio=performance.now();
            const response = await fetch(base_url+"/Presupuesto/Reportes/Otros/ConsolidadoCdp/generar",{method:"POST",body:formData});
            const objData = await response.json();
            const tiempoFin=performance.now();
            this.tiempoRespuesta = Number(
                ((tiempoFin - tiempoInicio) / 1000).toFixed(2)
            );
            this.isLoading = false;
            this.arrInfo = objData.datos;
            this.arrTotal = objData.totales;
            this.arrTendenciaCDP = objData.tendencia_cdp;
            this.totalCDP = new Set(
                this.arrInfo.map(cdp => cdp.cdp)
            ).size;

            this.valorTotalCDP = Number(this.arrTotal.total_cdp || 0);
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
    },
}

const VueApp = Vue.createApp(app);
VueApp.config.globalProperties.$formatNumber = formatNumber;
VueApp.config.globalProperties.$cleanFormatNumber = cleanFormatNumber;

VueApp.component('line-chart2', {
    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart: null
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

            this.chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: this.datosMensuales.map(mes => mes.mes),
                    datasets: [{
                        label: "CDP emitidos",
                        data: this.datosMensuales.map(mes => mes.cantidad),
                        borderColor: "rgb(74, 144, 194)",
                        backgroundColor: "rgba(74, 144, 194,0.6)",
                        fill: false
                    }]
                },
                options: {
                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            formatter: function(value) {
                                return value.toLocaleString('es-CO');
                            },
                            color: '#000',
                            font: {
                                weight: 'bold',
                                size: 8
                            }
                        }
                    },
                    scales: {
                        yAxes: [{
                            ticks: {
                                callback: function(value) {
                                    return value.toLocaleString('es-CO');
                                },
                                beginAtZero: true,
                                fontSize: 10
                            },
                            scaleLabel: {
                                display: true,
                                labelString: 'Cantidad de CDP',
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

VueApp.component('line-chart3', {
    props: ['datosMensuales'],

    template: '<canvas ref="canvas" width="400" height="200"></canvas>',

    data() {
        return {
            chart: null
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

            this.chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: this.datosMensuales.map(mes => mes.mes),
                    datasets: [{
                        label: "Valor de CDP",
                        data: this.datosMensuales.map(mes => mes.monto),
                        borderColor: "rgb(74, 144, 194)",
                        backgroundColor: "rgba(74, 144, 194,0.6)",
                        fill: false
                    }]
                },
                options: {
                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 0
                                }) + ' M';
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
                                    return '$ ' + (value / 1000000).toLocaleString('es-CO') + ' M';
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



VueApp.mount("#myapp");
