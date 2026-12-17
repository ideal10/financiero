/**
 * Contabilidad > Herramientas > Estado comprobantes > Comparación > Comparar
 * liquidación de nómina (hasta 2025 y 2026) y egreso de nómina 2026 -
 * contabilidad: one script for the three screens, told apart by the source
 * (`fuente`) the view leaves in #fuente-comparacion. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararNominaContabilidadController.php,
 * which computes it through App\Accounting\PayrollVoucherComparison like the
 * legacy cont-comparacion-*Nomina*.php pages, and exports it to Excel with the
 * filters of the last Comparar. The 2026 sources also filter by Estado (Todos,
 * Con diferencias). Opened with ?fecha=&fecha2=&estado= (as the screen leaves
 * its URL after Comparar) it compares right away.
 */
import { exportarFiltros } from "./reporte_comprobantes.js";

const urlControlador = base_url + "/Contabilidad/Herramientas/EstadoComprobantes/CompararNominaContabilidad";
const elementoFuente = document.getElementById("fuente-comparacion");
const fuente = elementoFuente.value;
const urlReporte = elementoFuente.dataset.url;
const tieneFiltroEstado = elementoFuente.dataset.estado === "1";

/** The row colour of each status (css/style.css), for the legacy yellow and green rows. */
const clasesEstado = {
    difference: "row-status status-amber",
    no_posting_required: "row-status status-teal",
};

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
            objFiltros: {
                fecha: params.get("fecha") ?? "",
                fecha2: params.get("fecha2") ?? "",
                estado: params.get("estado") ?? "1",
            },
            arrDocumentos: null,
            objGenerado: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,
        };
    },
    computed: {
        /** The rows rendered so far: the whole report is loaded, but long ones are drawn in batches. */
        arrFilasVisibles() {
            return this.arrDocumentos ? this.arrDocumentos.slice(0, this.intFilasVisibles) : [];
        },
        hayMasFilas() {
            return this.arrDocumentos !== null && this.intFilasVisibles < this.arrDocumentos.length;
        },
        /**
         * Height of the empty row standing in for the rows not rendered yet,
         * so the scrollbar has its final size from the start.
         */
        altoPendiente() {
            return this.hayMasFilas ? (this.arrDocumentos.length - this.intFilasVisibles) * this.floatAltoFila : 0;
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

        /** The row classes of a status; none for the rows that match. */
        claseEstado(estado) {
            return clasesEstado[estado] ?? "";
        },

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
            this.intFilasVisibles = Math.min(this.intFilasVisibles + filas, this.arrDocumentos.length);
            this.$nextTick(() => this.ajustarFilas());
        },

        /** The average height of the rows rendered, used to size the empty row. */
        medirAltoFila() {
            const filas = this.$refs.contenedor.querySelectorAll("tr.fila-comparacion");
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
                Swal.fire("Error!", "Se debe ingresar Fecha Inicial y Fecha Final", "error");
                return;
            }
            if (this.objFiltros.fecha > this.objFiltros.fecha2) {
                Swal.fire("Error!", "La Fecha Inicial no puede ser mayor a la Fecha Final", "error");
                return;
            }
            const { estado, ...periodo } = this.objFiltros;
            const filtros = { ...periodo, ...(tieneFiltroEstado ? { estado } : {}), fuente };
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
            const { fuente: _fuente, ...enUrl } = filtros;
            window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(enUrl).toString());
        },

        /** The Excel of the last Comparar, in a new tab. */
        exportar() {
            exportarFiltros(urlControlador + "/exportar", this.objGenerado);
        },

        /**
         * The document's voucher in the voucher screen
         * (contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}),
         * in another tab, as the legacy double click did; nothing when the
         * voucher type has no category.
         */
        abrirComprobante(fila) {
            if (fila.voucher_category === "") {
                return;
            }
            const ruta = [fila.voucher_category, fila.voucher_type, fila.voucher_number].map(encodeURIComponent).join("/");
            window.open(base_url + "/contabilidad/procesos/comprobantes/buscar/" + ruta);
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
