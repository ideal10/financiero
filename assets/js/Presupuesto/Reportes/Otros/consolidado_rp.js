/**
 * Presupuesto > Reportes > Reporte de compromisos. Los datos, el PDF y el
 * Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Otros/ConsolidadoRpController.php
 * (ver docs/es/presupuesto/consolidado-rp.md).
 */
import { Grafica } from "../Ejecuciones/graficas/grafica.js";
import { parametros, tomarDeUrl } from "../Ejecuciones/parametros.js";
import { SelectorMultiple } from "../Ejecuciones/selector_multiple.js";
import { cargarChart, graficasPorMes, totalExpedido } from "./expedidos_por_mes.js";

const URL_REPORTE = "presupuesto/reportes/otros/consolidado-rp/";

/** Las columnas de valores, en el orden de la tabla y del resumen. */
const COLUMNAS = [
    { campo: "compromiso", nombre: "Compromiso" },
    { campo: "obligacion", nombre: "Obligaciones" },
    { campo: "saldo", nombre: "Saldo compromiso" },
    { campo: "pago", nombre: "Pagos" },
    { campo: "por_pagar", nombre: "Por pagar" },
];

const PESTANAS = { tabla: "Tabla", graficas: "Gráficas" };

const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

const app = {
    components: { Grafica, SelectorMultiple },
    data() {
        return {
            columnas: COLUMNAS,
            pestanas: PESTANAS,
            strPestana: "tabla",
            objFiltros: { fecha_inicial: "", fecha_final: "", dependencia: [], vigencia: [], tipo: "", filtro_saldo: "", filtro_pagar: "" },
            objErrores: {},
            arrDependencias: [],
            arrTipos: [],
            arrVigencias: [],
            arrFilas: [],
            objTotales: {},
            /** Los RP expedidos por mes: { mes, cantidad, valor }. */
            arrMeses: [],
            /** Los egresos que no llevan a un RP con rubros: no están en la tabla. */
            arrPagosSinRp: [],
            strNotaSinRp: "",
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
            if (!texto) {
                return this.arrFilas;
            }
            return this.arrFilas.filter((fila) =>
                [fila.rp, fila.cdp, fila.rubro, fila.descripcion, fila.documento, fila.tercero, fila.objeto, fila.contrato].join(" ").toLowerCase().includes(texto));
        },
        graficas() {
            return graficasPorMes(this.arrMeses, "RP");
        },
        /** Lo expedido en el rango, antes de reversiones: los totales de las gráficas. */
        expedido() {
            return totalExpedido(this.arrMeses);
        },
    },
    async mounted() {
        const respuesta = await this.enviar("opciones");
        if (!respuesta.status) {
            alerta(respuesta.msg);
            return;
        }
        this.arrDependencias = respuesta.dependencias;
        this.arrTipos = respuesta.tipos;
        this.arrVigencias = respuesta.vigencias;
        this.objFiltros.fecha_inicial = respuesta.fecha_inicial;
        this.objFiltros.fecha_final = respuesta.fecha_final;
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
            this.arrMeses = respuesta.meses;
            this.arrPagosSinRp = respuesta.pagos_sin_rp;
            this.strNotaSinRp = respuesta.nota_sin_rp;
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
        enlaceEgreso(pago) {
            return `${base_url}/${pago.nomina ? "teso-pagonominaver.php?idegre=" : "tesoreria/pagos/egresos/ver/"}${encodeURIComponent(pago.egreso)}`;
        },
        enlace(documento, numero, vigencia) {
            return `${base_url}/presupuesto/procesos/${documento}/ver/${encodeURIComponent(numero)}?vigencia=${encodeURIComponent(vigencia)}`;
        },
        formato(valor) {
            return Number(valor || 0).toLocaleString("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        totalVisible(campo) {
            return this.filasVisibles.reduce((total, fila) => total + Number(fila[campo] || 0), 0);
        },
    },
};

await cargarChart();

const App = Vue.createApp(app);
App.mount("#myapp");
