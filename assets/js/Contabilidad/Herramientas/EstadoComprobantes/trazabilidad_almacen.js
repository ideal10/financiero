/**
 * Contabilidad > Herramientas > Estado comprobantes > Trazabilidad >
 * Trazabilidad documentos radicados stock de almacén and Trazabilidad
 * entradas almacén: one script for the two screens, told apart by the report
 * (`reporte`) the view leaves in #reporte-trazabilidad. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/TrazabilidadAlmacenController.php,
 * which computes it through Modules\Contabilidad\TrazabilidadAlmacen like the
 * legacy cont-trazabilidadRadicados.php and
 * cont-trazabilidadEntradasAlmacen.php, and exports it to Excel with the
 * filters of the last Buscar. Opened with ?fecha=&fecha2= (as the screen
 * leaves its URL after Buscar) it searches right away.
 */
import { exportarFiltros } from "./reporte_comprobantes.js";

const urlControlador = base_url + "/Contabilidad/Herramientas/EstadoComprobantes/TrazabilidadAlmacen";
const elementoReporte = document.getElementById("reporte-trazabilidad");
const reporte = elementoReporte.value;
const urlReporte = elementoReporte.dataset.url;

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

/**
 * The table rows of a stock filing: its payment orders and warehouse entries
 * side by side, then a row with both totals, as many times as the legacy
 * page printed them (`repetitions`). The filing's cells go on its first row.
 */
function filasRadicado(traza, indice) {
    const filas = [];
    const lineas = Math.max(traza.payment_orders.length, traza.warehouse_entries.length);
    for (let repeticion = 0; repeticion < traza.repetitions; repeticion++) {
        for (let linea = 0; linea < lineas; linea++) {
            filas.push({ orden: traza.payment_orders[linea] ?? null, entrada: traza.warehouse_entries[linea] ?? null });
        }
        filas.push({ isTotal: true, totalOrdenes: traza.payment_orders_total_formatted, totalEntradas: traza.warehouse_entries_total_formatted });
    }
    return filas.map((fila, posicion) => ({ ...fila, key: indice + "-" + posicion, traza: posicion === 0 ? traza : null }));
}

/** The table rows of a warehouse entry: one per budget line it traces to, at least one. The entry's cells go on its first row. */
function filasEntrada(traza, indice) {
    const destinos = traza.destinations.length > 0 ? traza.destinations : [null];
    return destinos.map((destino, posicion) => ({ key: indice + "-" + posicion, traza: posicion === 0 ? traza : null, destino }));
}

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        return {
            isLoading: false,
            isFiltrosOcultos: false,
            objFiltros: {
                fecha: params.get("fecha") ?? "",
                fecha2: params.get("fecha2") ?? "",
            },
            arrDocumentos: null,
            objGenerado: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,
        };
    },
    computed: {
        /** Every table row of the report, a filing or an entry spreading over several. */
        arrFilas() {
            const filas = reporte === "radicados" ? filasRadicado : filasEntrada;
            return (this.arrDocumentos ?? []).flatMap((traza, indice) => filas(traza, indice));
        },
        /** The rows rendered so far: the whole report is loaded, but long ones are drawn in batches. */
        arrFilasVisibles() {
            return this.arrFilas.slice(0, this.intFilasVisibles);
        },
        hayMasFilas() {
            return this.intFilasVisibles < this.arrFilas.length;
        },
        /**
         * Height of the empty row standing in for the rows not rendered yet,
         * so the scrollbar has its final size from the start.
         */
        altoPendiente() {
            return this.hayMasFilas ? (this.arrFilas.length - this.intFilasVisibles) * this.floatAltoFila : 0;
        },
    },
    watch: {
        /** Folding the filters makes the table taller, so it may need more rows. */
        isFiltrosOcultos() {
            this.$nextTick(() => this.programarAjuste());
        },
    },
    async mounted() {
        this.alRedimensionar = () => this.programarAjuste();
        window.addEventListener("resize", this.alRedimensionar);
        await this.getDatos();
        if (new URLSearchParams(window.location.search).has("fecha")) {
            this.generar();
        }
    },
    beforeUnmount() {
        window.removeEventListener("resize", this.alRedimensionar);
    },
    methods: {
        /** Shared text formatter (funciones_generales.js), so the table does not show everything in capitals. */
        textoOracion,

        /** Runs ajustarFilas() once per frame at most, as the table scrolls. */
        programarAjuste() {
            if (this.isAjustePendiente) {
                return;
            }
            this.isAjustePendiente = true;
            requestAnimationFrame(() => {
                this.isAjustePendiente = false;
                this.ajustarFilas();
            });
        },

        /** Renders the rows down to the visible part of the table, plus a margin. */
        ajustarFilas() {
            const contenedor = this.$refs.contenedor;
            const pendiente = this.$refs.pendiente;
            if (!contenedor || !pendiente || !this.hayMasFilas) {
                return;
            }
            this.medirAltoFila();
            const inicioPendiente = pendiente.getBoundingClientRect().top - contenedor.getBoundingClientRect().top;
            const faltante = contenedor.clientHeight + margenPrevio - inicioPendiente;
            if (faltante <= 0) {
                return;
            }
            const filas = Math.max(filasPorTanda, Math.ceil(faltante / this.floatAltoFila));
            this.intFilasVisibles = Math.min(this.intFilasVisibles + filas, this.arrFilas.length);
            this.$nextTick(() => this.ajustarFilas());
        },

        /** The average height of the rows rendered, used to size the empty row. */
        medirAltoFila() {
            const filas = this.$refs.contenedor.querySelectorAll("tr.fila-traza");
            if (filas.length === 0) {
                return;
            }
            const alto = (filas[filas.length - 1].getBoundingClientRect().bottom - filas[0].getBoundingClientRect().top) / filas.length;
            if (alto > 0) {
                this.floatAltoFila = alto;
            }
        },

        /** The legacy default dates (January 1 of this year and today) for the empty ones. */
        async getDatos() {
            const objData = await this.post("/getDatos", new FormData());
            if (objData?.status) {
                this.objFiltros.fecha ||= objData.fecha;
                this.objFiltros.fecha2 ||= objData.fecha2;
            }
        },

        async generar() {
            if (this.objFiltros.fecha === "" || this.objFiltros.fecha2 === "") {
                Swal.fire("Error!", "Ingrese las fechas", "error");
                return;
            }
            if (this.objFiltros.fecha > this.objFiltros.fecha2) {
                Swal.fire("Error!", "La Fecha Inicial no puede ser mayor a la Fecha Final", "error");
                return;
            }
            const filtros = { ...this.objFiltros, reporte };
            const formData = new FormData();
            Object.entries(filtros).forEach(([clave, valor]) => formData.append(clave, valor));

            this.isLoading = true;
            const objData = await this.post("/getReporte", formData);
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Atención!", objData.msg, "warning");
                return;
            }
            this.arrDocumentos = objData.data;
            this.objGenerado = filtros;
            this.intFilasVisibles = filasPorTanda;
            this.$refs.contenedor.scrollTop = 0;
            this.$nextTick(() => this.ajustarFilas());
            window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(this.objFiltros).toString());
        },

        /** The Excel of the last Buscar, in a new tab. */
        exportar() {
            exportarFiltros(urlControlador + "/exportar", this.objGenerado);
        },

        /** The purchase destination filing in its screen (contabilidad/procesos/radicar-destino/ver/{id}), in another tab. */
        abrirRadicado(id) {
            window.open(base_url + "/contabilidad/procesos/radicar-destino/ver/" + encodeURIComponent(id));
        },

        async post(ruta, formData) {
            try {
                const response = await fetch(urlControlador + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                Swal.fire("Error", "No se pudo consultar el reporte.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
