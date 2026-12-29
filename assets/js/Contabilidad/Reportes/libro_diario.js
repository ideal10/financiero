/**
 * Contabilidad > Libros oficiales > Libro diario. The lines come from
 * app/Http/Controllers/Contabilidad/Reportes/LibroDiarioController.php, which computes them
 * through Modules\Contabilidad\LibroDiario like the legacy cont-librodiario.php.
 * Opened with ?periodo1=&anio=&orden=&resumido= (as the screen leaves its
 * URL after Generar) it generates right away.
 */
import { filtrosReporte } from "./filtros_reporte.js";

const urlControlador = base_url + "/Contabilidad/Reportes/LibroDiario";
const urlReporte = base_url + "/contabilidad/reportes/libro-diario";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

const app = {
    mixins: [filtrosReporte],
    avisos: {
        inicial: "Escoja el mes y el año, y pulse Generar.",
        generado: "Doble clic en una línea para abrir su comprobante.",
        exportaciones: ", el PDF, el Excel y el CSV",
    },
    data() {
        const params = new URLSearchParams(window.location.search);
        return {
            isLoading: false,
            arrMeses: [],
            arrAnios: [],
            arrOrdenes: [],
            objFiltros: {
                periodo1: params.get("periodo1") ?? "",
                anio: params.get("anio") ?? "",
                orden: params.get("orden") ?? "",
                resumido: params.get("resumido") === "1",
            },
            objGenerado: null,
            objReporte: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,
        };
    },
    computed: {
        /** The lines rendered so far: the whole report is loaded, but long ones are drawn in batches. */
        arrLineasVisibles() {
            return this.objReporte ? this.objReporte.entries.slice(0, this.intFilasVisibles) : [];
        },
        /** The month generated, e.g. "Marzo 2026". */
        strPeriodo() {
            const mes = this.arrMeses.find((item) => String(item.number) === this.objGenerado?.periodo1);
            return mes ? textoOracion(mes.name) + " " + this.objGenerado.anio : "";
        },
        hayMasLineas() {
            return this.objReporte !== null && this.intFilasVisibles < this.objReporte.entries.length;
        },
        /**
         * Height of the empty row standing in for the rows not rendered yet,
         * so the scrollbar has its final size from the start.
         */
        altoPendiente() {
            return this.hayMasLineas ? (this.objReporte.entries.length - this.intFilasVisibles) * this.floatAltoFila : 0;
        },
    },
    async mounted() {
        this.alRedimensionar = () => this.programarAjuste();
        window.addEventListener("resize", this.alRedimensionar);
        await this.getDatos();
        if (new URLSearchParams(window.location.search).has("periodo1")) {
            this.generar();
        }
    },
    beforeUnmount() {
        window.removeEventListener("resize", this.alRedimensionar);
    },
    methods: {
        /** Shared text formatters (funciones_generales.js), so the tables do not show everything in capitals. */
        textoOracion,
        textoNombrePropio,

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
            if (!contenedor || !pendiente || !this.hayMasLineas) {
                return;
            }
            this.medirAltoFila();
            const inicioPendiente = pendiente.getBoundingClientRect().top - contenedor.getBoundingClientRect().top;
            const faltante = contenedor.clientHeight + margenPrevio - inicioPendiente;
            if (faltante <= 0) {
                return;
            }
            const filas = Math.max(filasPorTanda, Math.ceil(faltante / this.floatAltoFila));
            this.intFilasVisibles = Math.min(this.intFilasVisibles + filas, this.objReporte.entries.length);
            this.$nextTick(() => this.ajustarFilas());
        },

        /**
         * The average height a line takes, band rows included (they sit
         * between the lines measured), used to size the empty row.
         */
        medirAltoFila() {
            const filas = this.$refs.contenedor.querySelectorAll("tr.fila-linea");
            if (filas.length === 0) {
                return;
            }
            const alto = (filas[filas.length - 1].getBoundingClientRect().bottom - filas[0].getBoundingClientRect().top) / filas.length;
            if (alto > 0) {
                this.floatAltoFila = alto;
            }
        },

        /** The months, the unlocked years and the orders of the filters; the first order is the default, as on the legacy screen. */
        async getDatos() {
            const objData = await this.post("/getDatos", new FormData());
            if (objData?.status) {
                this.arrMeses = objData.meses;
                this.arrAnios = objData.anios;
                this.arrOrdenes = objData.ordenes;
                if (this.objFiltros.orden === "" && this.arrOrdenes.length) {
                    this.objFiltros.orden = this.arrOrdenes[0].code;
                }
            }
        },

        /** The filters as the controller reads them. */
        filtros() {
            return { ...this.objFiltros, resumido: this.objFiltros.resumido ? "1" : "0" };
        },

        async generar() {
            const filtros = this.filtros();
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
            this.objReporte = objData.data;
            this.intFilasVisibles = filasPorTanda;
            this.$refs.contenedor.scrollTop = 0;
            this.$nextTick(() => this.ajustarFilas());
            const params = new URLSearchParams(Object.entries(filtros).filter(([, valor]) => valor !== "" && valor !== "0"));
            window.history.replaceState(null, "", urlReporte + "?" + params.toString());
        },

        /** The PDF, the Excel or the CSV, recomputed on the server with the filters of the last Generar. */
        exportar(formato) {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el libro primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/exportar";
            Object.entries({ ...this.objGenerado, formato }).forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        /** The voucher in the voucher screen (contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}), in another tab. */
        abrirComprobante(linea) {
            if (linea.voucher_category === "") {
                return;
            }
            const ruta = [linea.voucher_category, linea.voucher_type, linea.voucher_number].map(encodeURIComponent).join("/");
            window.open(base_url + "/contabilidad/procesos/comprobantes/buscar/" + ruta);
        },

        async post(ruta, formData) {
            try {
                const response = await fetch(urlControlador + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                Swal.fire("Error", "No se pudo consultar el libro diario.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
