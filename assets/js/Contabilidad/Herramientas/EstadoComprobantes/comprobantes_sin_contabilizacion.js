/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes sin contabilización. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinContabilizacionController.php,
 * which computes it through Modules\Contabilidad\ComprobantesSinContabilizacion like the legacy
 * cont-comprobantessincontabilizacion.php. Opened with
 * ?fecha=&fecha2=&tipocomprobante=&compcero= (as the screen leaves its URL
 * after Buscar) it searches right away.
 */
import { exportarFiltros } from "./reporte_comprobantes.js";

const urlControlador = base_url + "/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinContabilizacion";
const urlReporte = base_url + "/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-contabilizacion";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        return {
            isLoading: false,
            isFiltrosOcultos: false,
            arrTipos: [],
            objFiltros: {
                fecha: params.get("fecha") ?? "",
                fecha2: params.get("fecha2") ?? "",
                tipocomprobante: params.get("tipocomprobante") ?? "",
                compcero: params.get("compcero") === "S",
            },
            objGenerado: null,
            arrComprobantes: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,
        };
    },
    computed: {
        /** The rows rendered so far: the whole report is loaded, but long ones are drawn in batches. */
        arrFilasVisibles() {
            return this.arrComprobantes ? this.arrComprobantes.slice(0, this.intFilasVisibles) : [];
        },
        hayMasFilas() {
            return this.arrComprobantes !== null && this.intFilasVisibles < this.arrComprobantes.length;
        },
        /**
         * Height of the empty row standing in for the rows not rendered yet,
         * so the scrollbar has its final size from the start.
         */
        altoPendiente() {
            return this.hayMasFilas ? (this.arrComprobantes.length - this.intFilasVisibles) * this.floatAltoFila : 0;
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
            this.intFilasVisibles = Math.min(this.intFilasVisibles + filas, this.arrComprobantes.length);
            this.$nextTick(() => this.ajustarFilas());
        },

        /** The average height of the rows rendered, used to size the empty row. */
        medirAltoFila() {
            const filas = this.$refs.contenedor.querySelectorAll("tr.fila-comprobante");
            if (filas.length === 0) {
                return;
            }
            const alto = (filas[filas.length - 1].getBoundingClientRect().bottom - filas[0].getBoundingClientRect().top) / filas.length;
            if (alto > 0) {
                this.floatAltoFila = alto;
            }
        },

        /**
         * The voucher types of the filter, and the legacy default dates
         * (January 1 of this year and today) for the empty ones.
         */
        async getDatos() {
            const objData = await this.post("/getDatos", new FormData());
            if (objData?.status) {
                this.arrTipos = objData.tipos;
                this.objFiltros.fecha ||= objData.fecha;
                this.objFiltros.fecha2 ||= objData.fecha2;
            }
        },

        async generar() {
            const filtros = { ...this.objFiltros, compcero: this.objFiltros.compcero ? "S" : "" };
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
            this.objGenerado = filtros;
            this.arrComprobantes = objData.data;
            this.intFilasVisibles = filasPorTanda;
            this.$refs.contenedor.scrollTop = 0;
            this.$nextTick(() => this.ajustarFilas());
            window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(filtros).toString());
        },

        /** The Excel of the whole report, recomputed with the filters of the last Buscar. */
        exportar() {
            exportarFiltros(urlControlador + "/exportar", this.objGenerado);
        },

        /**
         * The voucher in the voucher screen
         * (contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}),
         * in another tab, as the legacy double click did.
         */
        abrirComprobante(fila) {
            if (fila.voucher_category === "") {
                return;
            }
            const ruta = [fila.voucher_category, fila.voucher_type_code, fila.voucher_number].map(encodeURIComponent).join("/");
            window.open(base_url + "/contabilidad/procesos/comprobantes/buscar/" + ruta);
        },

        /** The legacy reflect page of the voucher type, with ?consecutivo=, in another tab. */
        reflejar(fila) {
            window.open(base_url + "/" + fila.reflect_page + "?consecutivo=" + encodeURIComponent(fila.voucher_number));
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
