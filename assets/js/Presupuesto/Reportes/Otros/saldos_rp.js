/**
 * Presupuesto > Reportes > Saldos de registros presupuestales. Los datos y el
 * Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Otros/SaldosRpController.php
 * (ver docs/es/presupuesto/saldos-rp.md).
 */
import { parametros } from "../Ejecuciones/parametros.js";

const URL_REPORTE = "presupuesto/reportes/otros/saldos-rp/";

const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

/** Las fechas con que el servidor abre la vista; se leen antes de montar, que vacía la plantilla. */
const fechaDe = (id) => document.getElementById(id).dataset.inicial;
const FECHAS = { fecha_inicial: fechaDe("saldos-rp-fecha-inicial"), fecha_final: fechaDe("saldos-rp-fecha-final") };

const app = {
    data() {
        return {
            objFiltros: { contrato: "", ...FECHAS, acumulado: "0", con_saldo: "0" },
            objErrores: {},
            arrFilas: [],
            intCantidad: 0,
            /** Los filtros de la última consulta: con ellos sale el Excel. */
            objGenerado: null,
            strDescripcion: "",
            strBuscar: "",
            blnCargando: false,
            isFiltrosOcultos: false,
        };
    },
    computed: {
        /** Las columnas son las de las filas leídas, no las del botón. */
        blnAcumulado() {
            return (this.objGenerado ?? this.objFiltros).acumulado == "1";
        },
        filasVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            if (!texto) {
                return this.arrFilas;
            }
            return this.arrFilas.filter((fila) =>
                [fila.contrato, fila.rp, fila.cdp, fila.concepto, fila.documento, fila.tercero, fila.rubro, fila.cuenta, fila.nombreCuenta, fila.fuente, fila.nombreFuente, fila.bpin].join(" ").toLowerCase().includes(texto));
        },
        strVacio() {
            if (this.blnCargando) {
                return "Cargando…";
            }
            if (!this.objGenerado) {
                return "Elija los filtros y pulse Generar.";
            }
            return this.arrFilas.length ? "Ninguna fila coincide con la búsqueda." : "No hay registros presupuestales con esos filtros.";
        },
    },
    methods: {
        async generar() {
            this.objErrores = {};
            this.blnCargando = true;
            let respuesta;
            try {
                respuesta = await (await fetch(base_url + "/" + URL_REPORTE + "datos", { method: "POST", body: parametros(new FormData(), this.objFiltros) })).json();
            } catch (error) {
                respuesta = { status: false, msg: "No se pudo comunicar con el servidor." };
            }
            this.blnCargando = false;
            if (!respuesta.status) {
                this.objErrores = respuesta.errores || {};
                this.isFiltrosOcultos = false;
                alerta(Object.values(this.objErrores)[0]?.[0] || respuesta.msg);
                return;
            }
            this.arrFilas = respuesta.filas;
            this.intCantidad = respuesta.cantidad;
            this.strDescripcion = respuesta.descripcion;
            this.objGenerado = respuesta.filtros;
            this.strBuscar = "";
        },
        /** Cambia un filtro de botones (acumulado o con_saldo); si ya había un reporte, lo vuelve a leer. */
        async elegir(filtro, valor) {
            if (this.blnCargando || this.objFiltros[filtro] == valor) {
                return;
            }
            this.objFiltros[filtro] = valor;
            if (this.objGenerado) {
                await this.generar();
            }
        },
        exportar() {
            if (!this.objGenerado) {
                alerta("Genere el reporte antes de exportarlo.");
                return;
            }
            window.open(base_url + "/" + URL_REPORTE + "excel?" + parametros(new URLSearchParams(), this.objGenerado).toString(), "_blank");
        },
        enlace(documento, numero, vigencia) {
            return `${base_url}/presupuesto/procesos/${documento}/ver/${encodeURIComponent(numero)}?vigencia=${encodeURIComponent(vigencia)}`;
        },
        formato(valor) {
            return Number(valor || 0).toLocaleString("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        totalVisible(campo) {
            return this.filasVisibles.reduce((total, fila) => total + fila[campo], 0);
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
