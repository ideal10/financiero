/**
 * Presupuesto > Reportes > Valor de RP por rubros presupuestales. Los datos y
 * el Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/ValorRpRubrosController.php
 * (ver docs/es/presupuesto/valor-rp-rubros.md).
 */
import { parametros } from "./parametros.js";

const URL_REPORTE = "presupuesto/reportes/ejecuciones/valor-rp-rubros/";

const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

/** Las fechas con que el servidor abre la vista; se leen antes de montar, que vacía la plantilla. */
const fechaDe = (id) => document.getElementById(id).dataset.inicial;
const FECHAS = { fecha_inicial: fechaDe("rp-rubros-fecha-inicial"), fecha_final: fechaDe("rp-rubros-fecha-final") };

const app = {
    data() {
        return {
            objFiltros: { ...FECHAS },
            objErrores: {},
            arrFilas: [],
            intCantidad: 0,
            /** Las fechas de la última consulta: con ellas sale el Excel. */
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
                [fila.rubro, fila.nombreRubro, fila.fuente, fila.nombreFuente, fila.rp, fila.cdp, fila.tercero, fila.contrato, fila.objeto].join(" ").toLowerCase().includes(texto));
        },
        totalVisible() {
            return this.filasVisibles.reduce((total, fila) => total + fila.valor, 0);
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
                alerta(Object.values(this.objErrores)[0]?.[0] || respuesta.msg);
                return;
            }
            this.arrFilas = respuesta.filas;
            this.intCantidad = respuesta.cantidad;
            this.strRango = respuesta.rango;
            this.objGenerado = respuesta.filtros;
            this.strBuscar = "";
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
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
