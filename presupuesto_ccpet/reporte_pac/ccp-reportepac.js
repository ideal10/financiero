const URL ='presupuesto_ccpet/reporte_pac/ccp-reportepac.php';
const URLEXPORT = 'presupuesto_ccpet/reporte_pac/reportepac_controller_export.php';

const app = {
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            txtSearch:"",
            isCheckAll:1,
            txtResultados:0,
            arrFuentes:[],
            arrFuentesCopy:[],
            txtFechaInicial:new Date(new Date().getFullYear(),0,1).toISOString().split("T")[0],
            txtFechaFinal:new Date().toISOString().split("T")[0],
            selectGasto:"1",
            arrData: [],
            arrDataIngresos:[],
            mesesUnicos:[],
            sumatorias:[],
            arrTotalMensuales: [],
            arrDatosPredictivos: [],
            totalPagos:0,
            totalRecaudo:0,
            tiempoRespuesta:0,
        }
    },
    mounted() {
        this.getData();
    },
    methods: {

        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
            formData.append("sumatorias",this.sumatorias);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrFuentes = objData.fuentes;
            this.arrFuentesCopy = objData.fuentes;
            this.txtResultados = this.arrFuentesCopy.length;

        },
        search:function(type=""){
            let search = "";
            if(type == "modal")search = this.txtSearch.toLowerCase();
            if(type=="modal"){
                this.arrFuentesCopy = [...this.arrFuentes.filter(e=>e.codigo.toLowerCase().includes(search) || e.nombre.toLowerCase().includes(search))];
                this.txtResultados = this.arrFuentesCopy.length;
            }
        },
        generate: async function(){
            const arrFuentes = this.arrFuentes.filter(e=>e.is_checked);
            const formData = new FormData();
            formData.append("action","gen");
            formData.append("fecha_inicial",this.txtFechaInicial);
            formData.append("fecha_final",this.txtFechaFinal);
            formData.append("gasto",this.selectGasto);
            formData.append("fuentes",JSON.stringify(arrFuentes));
            this.isLoading = true;
            const tiempoInicio=performance.now();
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            const tiempoFin=performance.now();
            this.tiempoRespuesta = Number(
                ((tiempoFin - tiempoInicio) / 1000).toFixed(2)
            );
            this.isLoading = false;
            this.arrData = objData.datos;
            this.arrTotalMensuales = objData.graficas;
            this.totalRecaudo = this.arrTotalMensuales.reduce((total, mes) => total + mes.recaudo, 0);
            this.totalPagos = this.arrTotalMensuales.reduce((total, mes) => total + mes.pago, 0);
            this.arrDataIngresos = await this.agruparPorMesFuentes(this.arrData);
            this.sumatorias = this.sumarTotales(this.arrDataIngresos);
            this.arrDatosPredictivos = objData.predictivas;
            console.log(this.arrDataIngresos);
        },
        sumarTotales:function(datos){
            return datos.map(fuente => {
                const sumaRecaudos = Object.values(fuente.recaudos).reduce((acc, val) => acc + val, 0);
                const sumaPagos = Object.values(fuente.pagos).reduce((acc, val) => acc + val, 0);
                const sumaDiferencias = Object.values(fuente.diferencias).reduce((acc, val) => acc + val, 0);

                return {
                  ...fuente,
                  sumaRecaudos,
                  sumaPagos,
                  sumaDiferencias
                };
            });
        },
                // Se suman los valores
        agruparPorMesFuentes: async function(datos){
            console.log(datos);
            this.mesesUnicos = [...new Set(datos.map(item => item.mes))];
            this.mesesUnicos.sort();
            const resultado = {};

            datos.forEach(({ codigo, nombre, mes, recaudo, pago }) => {
                if (!resultado[codigo]) {
                  resultado[codigo] = { nombre, codigo, recaudos: {}, pagos: {}, diferencias: {} };
                }
                resultado[codigo].recaudos[mes] = recaudo;
                resultado[codigo].pagos[mes] = pago;
                resultado[codigo].diferencias[mes] = recaudo - pago; // Diferencia
              });

            return Object.values(resultado);
            /* return datos.reduce((resultado, item) => {
                const { mes, codigo, recaudo, pago } = item;

                // Si el mes no existe en el resultado, se crea
                if (!resultado[mes]) {
                    resultado[mes] = {};
                }

                // Si la fuente no existe dentro del mes, se crea
                if (!resultado[mes][codigo]) {
                    resultado[mes][codigo] = { recaudo: 0, pago: 0 };
                }

                // Se suman los valores de recaudo y pago
                resultado[mes][codigo].recaudo += recaudo;
                resultado[mes][codigo].pago += pago;

                return resultado;
            }, {}); */
        },

        changeStatus:function(codigo){
            const index = this.arrFuentes.findIndex(e=>e.codigo == codigo);
            this.arrFuentes[index].is_checked = !this.arrFuentes[index].is_checked;
            const flag = this.arrFuentes.every((e)=>e.is_checked == true);
            this.isCheckAll = flag;
        },
        changeAll:function(){
            this.arrFuentes.forEach(e => {
                e.is_checked = this.isCheckAll;
            });
        },
        exportData:function(type){
            if(app.arrData.length == 0){
                Swal.fire("Atención!","Debe generar el reporte para generar el excel.","warning");
                return false;
            }
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action= URLEXPORT;

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            addField("fecha_inicial",this.txtFechaInicial);
            addField("fecha_final",this.txtFechaFinal);
            addField("action",type == 1 ? "pdf" : "excel");
            addField("sumatorias",JSON.stringify(this.sumatorias));
            addField("mesesUnicos",JSON.stringify(this.mesesUnicos));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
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
};

const vueApp = new Vue(app);




Vue.component('line-chart3', {
    props: ['datosMensuales'],

    template: `
        <div style="height:350px;width:95%;">
            <canvas ref="canvas"></canvas>
        </div>
    `,

    data() {
        return {
            chart: null
        }
    },

    watch: {
        datosMensuales: {
            handler() {
                this.crearGrafica();
            },
            deep: true
        }
    },

    mounted() {
        this.crearGrafica();
    },

    beforeDestroy() {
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

            if (!Array.isArray(this.datosMensuales) ||
                this.datosMensuales.length === 0) {
                return;
            }

            const meses = [
                '2026-01', '2026-02', '2026-03',
                '2026-04', '2026-05', '2026-06',
                '2026-07', '2026-08', '2026-09',
                '2026-10', '2026-11', '2026-12'
            ];

            const nombresMeses = [
                'Enero', 'Febrero', 'Marzo', 'Abril',
                'Mayo', 'Junio', 'Julio', 'Agosto',
                'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
            ];

            const recaudosHistoricos = Array(12).fill(null);
            const pagosHistoricos = Array(12).fill(null);

            const recaudosProyectados = Array(12).fill(null);
            const pagosProyectados = Array(12).fill(null);

            this.datosMensuales.forEach(item => {

                const posicion = meses.indexOf(item.mes);

                if (posicion === -1) return;

                if (item.proyectado) {

                    recaudosProyectados[posicion] =
                        Number(item.recaudo_proyectado);

                    pagosProyectados[posicion] =
                        Number(item.pago_proyectado);

                } else {

                    recaudosHistoricos[posicion] =
                        Number(item.recaudo);

                    pagosHistoricos[posicion] =
                        Number(item.pago);
                }
            });

            const ultimoHistorico = recaudosHistoricos.reduce(
                (ultimo, valor, index) => valor !== null ? index : ultimo,
                -1
            );

            if (ultimoHistorico >= 0) {

                recaudosProyectados[ultimoHistorico] =
                    recaudosHistoricos[ultimoHistorico];

                pagosProyectados[ultimoHistorico] =
                    pagosHistoricos[ultimoHistorico];
            }

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'line',

                data: {
                    labels: nombresMeses,

                    datasets: [
                        {
                            label: 'Recaudos Históricos',
                            data: recaudosHistoricos,
                            borderColor: 'rgb(65, 146, 120)',
                            backgroundColor: 'rgba(65, 146, 120, 0.20)',
                            borderWidth: 2,
                            fill: true,
                            lineTension: 0
                        },
                        {
                            label: 'Pagos Históricos',
                            data: pagosHistoricos,
                            borderColor: 'rgb(192, 100, 45)',
                            backgroundColor: 'rgba(192, 100, 45, 0.20)',
                            borderWidth: 2,
                            fill: true,
                            lineTension: 0
                        },
                        {
                            label: 'Recaudos Proyectados',
                            data: recaudosProyectados,
                            borderColor: 'rgb(65, 146, 120)',
                            backgroundColor: 'transparent',
                            borderDash: [6, 5],
                            borderWidth: 2,
                            fill: false,
                            lineTension: 0,
                            pointRadius: 4
                        },
                        {
                            label: 'Pagos Proyectados',
                            data: pagosProyectados,
                            borderColor: 'rgb(192, 100, 45)',
                            backgroundColor: 'transparent',
                            borderDash: [6, 5],
                            borderWidth: 2,
                            fill: false,
                            lineTension: 0,
                            pointRadius: 4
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
                        mode: 'index',
                        intersect: false,

                        callbacks: {
                            label: function(item, data) {

                                const valor = data.datasets[
                                    item.datasetIndex
                                ].data[item.index];

                                if (valor === null) return null;

                                return data.datasets[item.datasetIndex].label +
                                    ': $ ' + Number(valor).toLocaleString('es-CO');
                            }
                        }
                    },

                    scales: {

                        yAxes: [{
                            ticks: {
                                beginAtZero: true,

                                callback: function(value) {
                                    return '$ ' +
                                        (value / 1000000).toLocaleString('es-CO') +
                                        ' M';
                                }
                            },

                            scaleLabel: {
                                display: true,
                                labelString: 'Valores en millones de pesos ($)'
                            }
                        }],

                        xAxes: [{
                            scaleLabel: {
                                display: true,
                                labelString: 'Meses de la vigencia 2026'
                            }
                        }]
                    }
                }
            });
        }
    }
});


Vue.component('line-chart2', {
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
                if (this.datosMensuales && this.datosMensuales.length > 0) {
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
                    labels: this.datosMensuales.map(mes => mes.mes),

                    datasets: [
                        {
                            label: "Recaudo total",
                            data: this.datosMensuales.map(mes => mes.recaudo),
                            backgroundColor: "rgba(65, 146, 120,0.8)",
                            borderColor: "rgb(65, 146, 120)",
                            borderWidth: 1
                        },
                        {
                            label: "Pagos totales",
                            data: this.datosMensuales.map(mes => mes.pago),
                            backgroundColor: "rgba(162, 68, 1, 0.8)",
                            borderColor: "rgb(162, 68, 1)",
                            borderWidth: 1
                        }
                    ]
                },

                options: {
                    responsive: true,

                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 1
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

                                return data.datasets[tooltipItem.datasetIndex].label +
                                    ': $ ' + Number(value).toLocaleString('es-CO');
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
                                labelString: 'Valores en millones de pesos ($)',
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

vueApp.$mount("#myapp");
