/**
 * Presupuesto > Reportes > Reporte por fuente de recursos. Los datos, el PDF y
 * el Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/ReporteFuentesController.php
 * (ver docs/es/presupuesto/reporte-fuentes.md).
 */
import { Grafica } from "./graficas/grafica.js";
import { parametros, tomarDeUrl } from "./parametros.js";
import { SelectorMultiple } from "./selector_multiple.js";
import { cargarChart } from "../Otros/expedidos_por_mes.js";

const URL_REPORTE = "presupuesto/reportes/ejecuciones/fuentes/";
const PESTANAS = { tabla: "Tabla", graficas: "Gráficas" };
const pareja = (nombre, campo) => ({ nombre, columnas: [{ campo: campo + "_ingresos", nombre: "Ingresos" }, { campo: campo + "_gastos", nombre: "Gastos" }] });
const GRUPOS = [
    pareja("Inicial", "inicial"),
    pareja("Adición", "adicion"),
    pareja("Reducción", "reduccion"),
    { nombre: "Traslados", columnas: [{ campo: "credito", nombre: "Crédito" }, { campo: "contracredito", nombre: "Contracrédito" }] },
    pareja("Definitivo", "definitivo"),
    { nombre: "Caja", columnas: [{ campo: "recaudo", nombre: "Recaudo" }, { campo: "pago", nombre: "Pago" }, { campo: "diferencia", nombre: "Diferencia (recaudo - pago)" }] },
];
const VERDE = "#419278";
const OCRE = "#a24401";
const ROJO = "#c04b4b";
const GRIS = "#94a3b8";
const COLORES = [VERDE, "#d6b866", "#4a90c2", OCRE, "#785ba0", ROJO, "#648ca0", "#b4825a", "#64a06e", "#967864"];
/** En la torta, las fuentes con este porcentaje del recaudo o menos van juntas. */
const PORCENTAJE_MENOR = 5;

const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

const numero = new Intl.NumberFormat("es-CO", { maximumFractionDigits: 0 });
const enMillones = (valor) => "$" + numero.format(valor / 1000000) + " M";
const recortar = (texto, largo) => (texto.length > largo ? texto.slice(0, largo - 1) + "…" : texto);

/** Barras horizontales con el valor en millones al lado y completo al pasar el cursor. */
const barras = (nombres, valores, colores) => ({
    tipo: "horizontalBar",
    datos: { labels: nombres, datasets: [{ data: valores, backgroundColor: colores }] },
    opciones: {
        legend: { display: false },
        layout: { padding: { right: 70 } },
        scales: { xAxes: [{ ticks: { beginAtZero: true, callback: enMillones } }] },
        tooltips: { callbacks: { label: (punto) => "$" + numero.format(punto.xLabel) } },
        plugins: { datalabels: { display: true, anchor: "end", align: "right", color: "#1e293b", font: { size: 10 }, formatter: enMillones } },
    },
});

const app = {
    components: { Grafica, SelectorMultiple },
    data() {
        return {
            pestanas: PESTANAS,
            grupos: GRUPOS,
            columnas: GRUPOS.flatMap((grupo) => grupo.columnas),
            strPestana: "tabla",
            /** La vigencia del gasto empieza en la actual, como en la legacy. */
            objFiltros: { fecha_inicial: "", fecha_final: "", vigencia_gasto: ["1"], fuentes: [] },
            objErrores: {},
            arrVigencias: [],
            arrFuentes: [],
            /** Una fila por fuente y vigencia del gasto; `descuadres` son sus columnas en rojo. */
            arrFilas: [],
            objTotales: {},
            /** Las bases de la red que no se pudieron abrir. */
            arrSinLeer: [],
            /** Los filtros de la última consulta: con ellos salen el PDF y el Excel. */
            objGenerado: null,
            strRango: "",
            strBuscar: "",
            strMostrar: "",
            blnCargando: false,
        };
    },
    computed: {
        filasVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            return this.arrFilas.filter((fila) => (!this.strMostrar || fila.descuadres.length) && (fila.fuente + " " + fila.nombre).toLowerCase().includes(texto));
        },
        /** Lo recaudado por fuente, de mayor a menor, con sus vigencias del gasto juntas. */
        recaudos() {
            const fuentes = {};
            this.arrFilas.forEach((fila) => {
                fuentes[fila.fuente] ??= { nombre: fila.nombre || fila.fuente, valor: 0 };
                fuentes[fila.fuente].valor += fila.recaudo;
            });
            return Object.values(fuentes).filter((fuente) => fuente.valor > 0).sort((una, otra) => otra.valor - una.valor);
        },
        graficaCaja() {
            const { recaudo, pago, diferencia } = this.objTotales;
            return barras(["Recaudos", "Pagos", diferencia < 0 ? "Déficit" : "Superávit"], [recaudo, pago, diferencia], [VERDE, OCRE, diferencia < 0 ? ROJO : "#4a90c2"]);
        },
        graficaParticipacion() {
            const total = this.recaudos.reduce((suma, fuente) => suma + fuente.valor, 0);
            const esMayor = (fuente) => (fuente.valor / total) * 100 > PORCENTAJE_MENOR;
            const partes = this.recaudos.filter(esMayor).map((fuente, indice) => ({ ...fuente, color: COLORES[indice % COLORES.length] }));
            const otras = this.recaudos.filter((fuente) => !esMayor(fuente)).reduce((suma, fuente) => suma + fuente.valor, 0);
            if (otras > 0) {
                partes.push({ nombre: "Otras fuentes", valor: otras, color: GRIS });
            }
            return {
                tipo: "doughnut",
                datos: { labels: partes.map((parte) => recortar(parte.nombre, 45)), datasets: [{ data: partes.map((parte) => parte.valor), backgroundColor: partes.map((parte) => parte.color) }] },
                opciones: {
                    legend: { position: "bottom", labels: { boxWidth: 12, fontSize: 10 } },
                    tooltips: { callbacks: { label: (punto, datos) => datos.labels[punto.index] + ": $" + numero.format(datos.datasets[0].data[punto.index]) } },
                    plugins: { datalabels: { display: true, color: "#fff", font: { size: 11, weight: "bold" }, formatter: (valor) => ((valor / total) * 100).toFixed(1) + "%" } },
                },
            };
        },
        graficaFuentes() {
            return {
                ...barras(this.recaudos.map((fuente) => recortar(fuente.nombre, 60)), this.recaudos.map((fuente) => fuente.valor), VERDE),
                alto: Math.max(200, this.recaudos.length * 24 + 60),
            };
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
        if (new URLSearchParams(location.search).has("fecha_inicial")) {
            // Sin vigencia en la URL son todas, no la que trae el formulario.
            this.objFiltros.vigencia_gasto = [];
        }
        if (tomarDeUrl(this.objFiltros)) {
            await this.generar();
        }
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
            this.objTotales = respuesta.totales;
            this.arrSinLeer = respuesta.sin_leer;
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
        totalVisible(campo) {
            return this.filasVisibles.reduce((total, fila) => total + fila[campo], 0);
        },
        formato(valor) {
            return Number(valor || 0).toLocaleString("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
    },
};

await cargarChart();

const App = Vue.createApp(app);
App.mount("#myapp");
