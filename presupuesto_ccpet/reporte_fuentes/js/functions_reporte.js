const URL ='presupuesto_ccpet/reporte_fuentes/controllers/reporte_controller.php';
const URLEXPORT = 'presupuesto_ccpet/reporte_fuentes/controllers/reporte_controller_export.php';
const app = {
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
            tiempoRespuesta:0,
            arrData: [],
            arrDatosGraficas:[]
        }
    },
    mounted() {
        this.getData();
    },
    methods: {

        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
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
            this.arrDatosGraficas= objData.graficas;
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
            if(this.arrData.length == 0){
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
            addField("data",JSON.stringify(this.arrData));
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

    computed: {
        totalRecaudado() {
            return this.arrDatosGraficas.reduce((total, fuente) => {
                return total + Number(fuente.recaudo || 0);
            }, 0);
        },

        totalPagado() {
            return this.arrDatosGraficas.reduce((total, fuente) => {
                return total + Number(fuente.pago || 0);
            }, 0);
        }
    },
};

const vueApp = Vue.createApp(app);


vueApp.component('line-chart2', {
    props: ['fuentes'],

    template: `
        <div style="height:350px;width:100%;">
            <canvas ref="canvas"></canvas>
        </div>
    `,

    data() {
        return {
            chart: null
        }
    },

    watch: {
        fuentes: {
            handler() {
                if (Array.isArray(this.fuentes)) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    mounted() {
        if (Array.isArray(this.fuentes) && this.fuentes.length > 0) {
            this.crearGrafica();
        }
    },

    beforeUnmount() {
        if (this.chart) {
            this.chart.destroy();
        }
    },

    methods: {

        crearGrafica() {

            if (!Array.isArray(this.fuentes)) return;

            if (this.chart) {
                this.chart.destroy();
            }

            const totalRecaudo = this.fuentes.reduce((total, fuente) => {
                return total + Number(fuente.recaudo || 0);
            }, 0);

            const totalPagos = this.fuentes.reduce((total, fuente) => {
                return total + Number(fuente.pago || 0);
            }, 0);

            const diferencia = totalRecaudo - totalPagos;

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'horizontalBar',

                data: {
                    labels: ['Superávit / Déficit de caja'],

                    datasets: [{
                        label: 'Diferencia entre recaudos y pagos',

                        data: [diferencia],

                        backgroundColor: diferencia >= 0
                            ? 'rgba(65, 146, 120, 0.7)'
                            : 'rgba(192, 75, 75, 0.7)',

                        borderColor: diferencia >= 0
                            ? 'rgb(65, 146, 120)'
                            : 'rgb(192, 75, 75)',

                        borderWidth: 1
                    }]
                },

                options: {

                    responsive: true,
                    maintainAspectRatio: false,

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



vueApp.component('line-chart3', {
    props: ['fuentes'],

    template: `
        <div style="height:400px;width:100%;">
            <canvas ref="canvas"></canvas>
        </div>
    `,

    data() {
        return {
            chart: null
        }
    },

    watch: {
        fuentes: {
            handler() {
                if (Array.isArray(this.fuentes)) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    mounted() {
        if (Array.isArray(this.fuentes) && this.fuentes.length > 0) {
            this.crearGrafica();
        }
    },

    beforeUnmount() {
        if (this.chart) {
            this.chart.destroy();
        }
    },

    methods: {

        crearGrafica() {

            if (!Array.isArray(this.fuentes)) return;

            if (this.chart) {
                this.chart.destroy();
            }
            


            const totalRecaudo = this.fuentes.reduce((total, fuente) => {
                return total + Number(fuente.recaudo || 0);
            }, 0);


            const fuentesGrandes = this.fuentes.filter(fuente => {
                const recaudo = Number(fuente.recaudo || 0);
                const porcentaje = totalRecaudo > 0
                    ? (recaudo / totalRecaudo) * 100
                    : 0;

                return porcentaje > 5;
            });

            const fuentesPequenas = this.fuentes.filter(fuente => {
                const recaudo = Number(fuente.recaudo || 0);
                const porcentaje = totalRecaudo > 0
                    ? (recaudo / totalRecaudo) * 100
                    : 0;

                return porcentaje <= 5 && recaudo > 0;
            });


            const nombres = fuentesGrandes.map(fuente => fuente.nombre);


            const valores = fuentesGrandes.map(fuente =>
                Number(fuente.recaudo || 0)
            );

            const totalOtrasFuentes = fuentesPequenas.reduce((total, fuente) => {
                return total + Number(fuente.recaudo || 0);
            }, 0);

        
            if (totalOtrasFuentes > 0) {
                nombres.push('Otras fuentes');
                valores.push(totalOtrasFuentes);
            }

            const colores = [
                'rgba(65, 146, 120, 0.85)',
                'rgba(214, 184, 102, 0.85)',
                'rgba(74, 144, 194, 0.85)',
                'rgba(162, 68, 1, 0.85)',
                'rgba(120, 91, 160, 0.85)',
                'rgba(192, 75, 75, 0.85)',
                'rgba(100, 140, 160, 0.85)',
                'rgba(180, 130, 90, 0.85)',
                'rgba(100, 160, 110, 0.85)',
                'rgba(150, 120, 100, 0.85)',
                'rgba(90, 130, 170, 0.85)'
            ];

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'doughnut',

                data: {
                    labels: nombres,

                    datasets: [{
                        label: 'Recaudo por fuente',
                        data: valores,
                        backgroundColor: nombres.map((nombre, index) =>
                            nombre === 'Otras fuentes'
                                ? 'rgba(180, 180, 180, 0.85)'
                                : colores[index % colores.length]
                        )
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
                            formatter: function(value, context) {

                                const data = context.chart.data.datasets[0].data;
                                const total = data.reduce((a, b) => a + b, 0);

                                return total > 0
                                    ? ((value / total) * 100).toFixed(1) + '%'
                                    : '';
                            },

                            color: '#fff',

                            font: {
                                weight: 'bold',
                                size: 11
                            }
                        }
                    },

                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem, data) {

                                const nombre = data.labels[tooltipItem.index];
                                const value = data.datasets[0].data[tooltipItem.index];

                                return nombre + ': $ ' +
                                    Number(value).toLocaleString('es-CO');
                            }
                        }
                    }
                }
            });
        }
    }
});



vueApp.component('line-chart4', {
    props: ['fuentes'],

    template: `
        <div style="height:550px;width:100%;">
            <canvas ref="canvas"></canvas>
        </div>
    `,

    data() {
        return {
            chart: null
        }
    },

    watch: {
        fuentes: {
            handler() {
                if (Array.isArray(this.fuentes)) {
                    this.crearGrafica();
                }
            },
            deep: true
        }
    },

    mounted() {
        if (Array.isArray(this.fuentes) && this.fuentes.length > 0) {
            this.crearGrafica();
        }
    },

    beforeUnmount() {
        if (this.chart) {
            this.chart.destroy();
        }
    },

    methods: {

        crearGrafica() {

            if (!Array.isArray(this.fuentes)) return;

            if (this.chart) {
                this.chart.destroy();
            }

           
            const fuentesOrdenadas = [...this.fuentes]
                .filter(fuente => Number(fuente.recaudo || 0) > 0)
                .sort((a, b) =>
                    Number(b.recaudo || 0) - Number(a.recaudo || 0)
                );

            const nombres = fuentesOrdenadas.map(fuente =>
                fuente.nombre
            );

            const valores = fuentesOrdenadas.map(fuente =>
                Number(fuente.recaudo || 0)
            );

            const ctx = this.$refs.canvas.getContext('2d');

            this.chart = new Chart(ctx, {
                type: 'horizontalBar',

                data: {
                    labels: nombres,

                    datasets: [{
                        label: 'Recaudo por fuente',

                        data: valores,

                        backgroundColor: 'rgba(65, 146, 120, 0.7)',
                        borderColor: 'rgb(65, 146, 120)',
                        borderWidth: 1
                    }]
                },

                options: {

                    responsive: true,
                    maintainAspectRatio: false,

                    plugins: {
                        datalabels: {
                            anchor: 'end',
                            align: 'right',

                            formatter: function(value) {
                                return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                    maximumFractionDigits: 1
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

                        xAxes: [{
                            ticks: {
                                beginAtZero: true,

                                callback: function(value) {
                                    return '$ ' + (value / 1000000).toLocaleString('es-CO', {
                                        maximumFractionDigits: 0
                                    });
                                },

                                fontSize: 11
                            },

                            scaleLabel: {
                                display: true,
                                labelString: 'Recaudo en millones ($)',
                                fontSize: 11
                            }
                        }],

                        yAxes: [{
                            ticks: {
                                fontSize: 11
                            }
                        }]
                    }
                }
            });
        }
    }
});



vueApp.mount("#myapp");




