/**
 * Presupuesto > Reportes > Reporte PAC. Los datos, el PDF y el Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/ReportePacController.php
 * (ver docs/es/presupuesto/reporte-pac.md).
 */
import { Grafica } from "./graficas/grafica.js";
import { parametros } from "./parametros.js";
import { SelectorMultiple } from "./selector_multiple.js";
import { cargarChart } from "../Otros/expedidos_por_mes.js";

const URL_REPORTE = "presupuesto/reportes/ejecuciones/pac/";
const PESTANAS = { tabla: "Tabla", graficas: "Gráficas", proyeccion: "Proyección" };
const SECCIONES = { recaudos: "Recaudos", pagos: "Pagos", diferencias: "Diferencias (recaudo - pago)" };
const VERDE = "#419278";
const OCRE = "#a24401";

const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

const numero = new Intl.NumberFormat("es-CO", { maximumFractionDigits: 0 });
const enMillones = (valor) => "$" + numero.format(valor / 1000000) + " M";

/** Las opciones comunes: el eje en millones y el valor completo al pasar el cursor. */
const opciones = (extra = {}) => ({
    layout: { padding: { top: 20 } },
    scales: { yAxes: [{ ticks: { beginAtZero: true, callback: enMillones } }] },
    tooltips: {
        mode: "index",
        intersect: false,
        callbacks: { label: (punto, datos) => datos.datasets[punto.datasetIndex].label + ": $" + numero.format(punto.yLabel) },
    },
    ...extra,
});

const app = {
    components: { Grafica, SelectorMultiple },
    data() {
        return {
            pestanas: PESTANAS,
            secciones: SECCIONES,
            strPestana: "tabla",
            /** La vigencia del gasto empieza en la actual, como en la legacy. */
            objFiltros: { fecha_inicial: "", fecha_final: "", vigencia_gasto: ["1"], fuentes: [] },
            objErrores: {},
            arrVigencias: [],
            arrFuentes: [],
            /** Cada fuente con los valores de cada sección: uno por mes y al final el total. */
            arrFilas: [],
            arrMeses: [],
            objResumen: {},
            objProyeccion: { anio: "", meses: [], aviso: "" },
            /** Los filtros de la última consulta: con ellos salen el PDF y el Excel. */
            objGenerado: null,
            strRango: "",
            strBuscar: "",
            blnCargando: false,
        };
    },
    computed: {
        filasVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            return texto ? this.arrFilas.filter((fila) => (fila.fuente + " " + fila.nombre).toLowerCase().includes(texto)) : this.arrFilas;
        },
        graficaMeses() {
            const barra = (label, campo, color) => ({ label, data: this.arrMeses.map((mes) => mes[campo]), backgroundColor: color });
            return {
                tipo: "bar",
                datos: { labels: this.arrMeses.map((mes) => mes.nombre), datasets: [barra("Recaudos", "recaudo", VERDE), barra("Pagos", "pago", OCRE)] },
                opciones: opciones({ plugins: { datalabels: { display: true, anchor: "end", align: "top", color: "#1e293b", font: { size: 9 }, formatter: enMillones } } }),
            };
        },
        graficaProyeccion() {
            const meses = this.objProyeccion.meses;
            const ultimo = meses.filter((mes) => !mes.proyectado).length - 1;
            const linea = (label, campo, color, proyectado) => ({
                label,
                // La línea proyectada arranca en el último mes completo, para que no quede cortada.
                data: meses.map((mes, indice) => (mes.proyectado == proyectado || (proyectado && indice == ultimo) ? mes[campo] : null)),
                borderColor: color,
                backgroundColor: color,
                borderDash: proyectado ? [6, 5] : [],
                lineTension: 0,
                fill: false,
            });
            const series = [linea("Recaudos", "recaudo", VERDE, false), linea("Pagos", "pago", OCRE, false)];
            if (meses.some((mes) => mes.proyectado)) {
                series.push(linea("Recaudos proyectados", "recaudo", VERDE, true), linea("Pagos proyectados", "pago", OCRE, true));
            }
            const config = opciones();
            // En el último mes completo la serie proyectada repite el valor real: no se muestra.
            config.tooltips.filter = (punto) => punto.datasetIndex < 2 || punto.index > ultimo;
            return { tipo: "line", datos: { labels: meses.map((mes) => mes.nombre), datasets: series }, opciones: config };
        },
    },
    async mounted() {
        const respuesta = await this.enviar("opciones");
        if (!respuesta.status) {
            alerta(respuesta.msg);
            return;
        }
        this.arrVigencias = respuesta.vigencias_gasto;
        this.arrFuentes = respuesta.fuentes;
        this.objFiltros.fecha_inicial = respuesta.fecha_inicial;
        this.objFiltros.fecha_final = respuesta.fecha_final;
    },
    methods: {
        async enviar(accion, datos = {}) {
            try {
                return await (await fetch(base_url + "/" + URL_REPORTE + accion, { method: "POST", body: parametros(new FormData(), datos) })).json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },
        async generar() {
            this.objErrores = {};
            this.blnCargando = true;
            const respuesta = await this.enviar("datos", this.objFiltros);
            this.blnCargando = false;
            if (!respuesta.status) {
                this.objErrores = respuesta.errores || {};
                alerta(Object.values(this.objErrores)[0]?.[0] || respuesta.msg);
                return;
            }
            this.arrFilas = respuesta.filas;
            this.arrMeses = respuesta.meses;
            this.objResumen = respuesta.resumen;
            this.objProyeccion = respuesta.proyeccion;
            this.strRango = respuesta.rango;
            this.objGenerado = respuesta.filtros;
            this.strBuscar = "";
        },
        exportar(formato) {
            if (!this.objGenerado) {
                alerta("Genere el reporte antes de exportarlo.");
                return;
            }
            window.open(base_url + "/" + URL_REPORTE + formato + "?" + parametros(new URLSearchParams(), this.objGenerado).toString(), "_blank");
        },
        /** Los totales de las fuentes que se ven, uno por mes y al final el del rango. */
        totalesVisibles(seccion) {
            return this.filasVisibles.reduce((totales, fila) => totales.map((total, indice) => total + fila[seccion][indice]), Array(this.arrMeses.length + 1).fill(0));
        },
        formato(valor) {
            return Number(valor || 0).toLocaleString("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
    },
};

await cargarChart();

const App = Vue.createApp(app);
App.mount("#myapp");
