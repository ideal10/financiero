/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Razonabilidad saldos finales. The report comes from
 * Controladores/Contabilidad/Herramientas/EstadoComprobantes/RazonabilidadSaldosFinales.php,
 * which computes it through App\Accounting\BalanceReasonableness like the
 * legacy cont-razonabilidadsaldofinal.php. Opened with ?fecha=&fecha2=&cc=
 * (as the screen leaves its URL after Generar) it generates right away.
 */
const urlControlador = base_url + "/Contabilidad/Herramientas/EstadoComprobantes/RazonabilidadSaldosFinales";
const urlReporte = base_url + "/contabilidad/herramientas/estado-comprobantes/razonabilidad-saldos-finales";
const urlAuxiliar = base_url + "/contabilidad/reportes/auxiliar-cuenta";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        return {
            isLoading: false,
            arrCentros: [],
            objFiltros: {
                fecha: params.get("fecha") ?? "",
                fecha2: params.get("fecha2") ?? "",
                cc: params.get("cc") ?? "",
            },
            objGenerado: null,
            objReporte: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,
        };
    },
    computed: {
        /** The rows rendered so far: the whole report is loaded, but long ones are drawn in batches. */
        arrFilasVisibles() {
            return this.objReporte ? this.objReporte.lines.slice(0, this.intFilasVisibles) : [];
        },
        hayMasFilas() {
            return this.objReporte !== null && this.intFilasVisibles < this.objReporte.lines.length;
        },
        /**
         * Height of the empty row standing in for the rows not rendered yet,
         * so the scrollbar has its final size from the start.
         */
        altoPendiente() {
            return this.hayMasFilas ? (this.objReporte.lines.length - this.intFilasVisibles) * this.floatAltoFila : 0;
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
            this.intFilasVisibles = Math.min(this.intFilasVisibles + filas, this.objReporte.lines.length);
            this.$nextTick(() => this.ajustarFilas());
        },

        /** The average height of the rows rendered, used to size the empty row. */
        medirAltoFila() {
            const filas = this.$refs.contenedor.querySelectorAll("tr.fila-cuenta");
            if (filas.length === 0) {
                return;
            }
            const alto = (filas[filas.length - 1].getBoundingClientRect().bottom - filas[0].getBoundingClientRect().top) / filas.length;
            if (alto > 0) {
                this.floatAltoFila = alto;
            }
        },

        /**
         * The cost centers of the filter, and the legacy default dates
         * (January 1 of this year and today) for the empty ones.
         */
        async getDatos() {
            const objData = await this.post("/getDatos", new FormData());
            if (objData?.status) {
                this.arrCentros = objData.centros;
                this.objFiltros.fecha ||= objData.fecha;
                this.objFiltros.fecha2 ||= objData.fecha2;
            }
        },

        async generar() {
            const filtros = { ...this.objFiltros };
            this.isLoading = true;
            const objData = await this.post("/getReporte", this.formData(filtros));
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
            window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(filtros).toString());
        },

        /**
         * The legacy Validar saldos CHIP Excel of the report last generated,
         * as the legacy button sent the rows on the screen.
         */
        exportar() {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el reporte primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/exportar";
            Object.entries(this.objGenerado).forEach(([clave, valor]) => {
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

        /**
         * A detail account's ledger in another tab, with the dates in the
         * filters at the time of the double click, as the legacy screen read
         * them (it opened cont-auxiliarcuenta.php, which forwards there).
         */
        abrirAuxiliar(linea) {
            if (!linea.detail) {
                return;
            }
            const params = new URLSearchParams({ cuenta: linea.account, fecha: this.objFiltros.fecha, fecha2: this.objFiltros.fecha2 });
            window.open(urlAuxiliar + "?" + params.toString());
        },

        formData(valores) {
            const formData = new FormData();
            Object.entries(valores).forEach(([clave, valor]) => formData.append(clave, valor));
            return formData;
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
