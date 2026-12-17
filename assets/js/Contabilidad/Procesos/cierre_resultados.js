/**
 * Contabilidad > Procesos > Cierre de resultados. The balances and the
 * vouchers come from app/Http/Controllers/Contabilidad/Procesos/CierreResultadosController.php,
 * which computes them through Modules\Contabilidad\CierreResultados like the legacy
 * cont-cierreresultados.php.
 *
 * The four buttons keep the order the legacy page enforced: Generar shows
 * the balances to close; Cerrar cuentas (after Generar, with a confirmation)
 * saves the closing voucher; Calcular resultado and Trasladar resultado
 * (after Cerrar cuentas) show and save the transfer of the result. Changing
 * the fiscal year or the cost center starts over. As in the legacy page,
 * nothing stops running Generar and Cerrar cuentas again, nor Trasladar
 * resultado twice, and the server computes every saved voucher again.
 */
const urlControlador = base_url + "/Contabilidad/Procesos/CierreResultados";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

/** The buttons the legacy page painted green after each step. */
const pasosHechos = {
    generar: ["generar"],
    cerrar: ["generar", "cerrar"],
    calcular: ["generar", "cerrar", "calcular"],
    trasladar: ["generar", "cerrar", "calcular", "trasladar"],
};

const app = {
    data() {
        return {
            isLoading: false,
            arrVigencias: [],
            arrCentros: [],
            objFiltros: {
                vigencia: "",
                cc: "",
            },
            /** The legacy oculto2: "" at first, "generado" after Generar and "cerrado" after Cerrar cuentas. */
            strEstado: "",
            arrPasosHechos: [],
            strTitulo: "Resultados cierre",
            objReporte: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,
        };
    },
    computed: {
        /** The rows rendered so far: the whole step is loaded, but long ones are drawn in batches. */
        arrFilasVisibles() {
            return this.objReporte ? this.objReporte.balances.slice(0, this.intFilasVisibles) : [];
        },
        hayMasFilas() {
            return this.objReporte !== null && this.intFilasVisibles < this.objReporte.balances.length;
        },
        /**
         * Height of the empty row standing in for the rows not rendered yet,
         * so the scrollbar has its final size from the start.
         */
        altoPendiente() {
            return this.hayMasFilas ? (this.objReporte.balances.length - this.intFilasVisibles) * this.floatAltoFila : 0;
        },
    },
    async mounted() {
        this.alRedimensionar = () => this.programarAjuste();
        window.addEventListener("resize", this.alRedimensionar);
        await this.getDatos();
    },
    beforeUnmount() {
        window.removeEventListener("resize", this.alRedimensionar);
    },
    methods: {
        /** Shared text formatters (funciones_generales.js), so the table does not show everything in capitals. */
        textoOracion,
        textoNombrePropio,

        async getDatos() {
            const objData = await this.post("/getDatos");
            if (objData?.status) {
                this.arrVigencias = objData.vigencias;
                this.arrCentros = objData.centros;
                if (this.arrVigencias.length === 0) {
                    Swal.fire("Atención!", "Su usuario no tiene una vigencia asignada.", "warning");
                }
            }
        },

        /** A new fiscal year or cost center has to be generated again. */
        reiniciar() {
            this.strEstado = "";
            this.arrPasosHechos = [];
        },

        async generar() {
            if (this.objFiltros.vigencia === "") {
                Swal.fire("Atención!", "Debe ingresar Vigencia", "warning");
                return;
            }
            if (this.objFiltros.cc === "") {
                Swal.fire("Atención!", "Debe ingresar centro de costo", "warning");
                return;
            }
            if (await this.paso("/getCierre", "Resultados cierre")) {
                this.strEstado = "generado";
                this.arrPasosHechos = pasosHechos.generar;
            }
        },

        async cerrarCuentas() {
            if (this.objFiltros.vigencia === "") {
                Swal.fire("Atención!", "Debe ingresar Vigencia", "warning");
                return;
            }
            if (this.strEstado !== "generado") {
                Swal.fire("Atención!", 'Se debe "Generar" primero', "warning");
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Está seguro de guardar?",
                text: "Se guardará el comprobante de cierre de cuentas de resultados de la vigencia " + this.objFiltros.vigencia + ".",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí",
                cancelButtonText: "No, cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            if (await this.paso("/guardarCierre", "Resultados cierre")) {
                this.strEstado = "cerrado";
                this.arrPasosHechos = pasosHechos.cerrar;
            }
        },

        async calcularResultado() {
            if (this.strEstado !== "cerrado") {
                Swal.fire("Atención!", "Debe cerrar cuentas primero", "warning");
                return;
            }
            if (await this.paso("/getTraslado", "Traslado del resultado")) {
                this.arrPasosHechos = pasosHechos.calcular;
            }
        },

        /** Saves right away, without a confirmation, as the legacy page did. */
        async trasladarResultado() {
            if (this.strEstado !== "cerrado") {
                Swal.fire("Atención!", "Debe cerrar cuentas primero", "warning");
                return;
            }
            if (await this.paso("/guardarTraslado", "Traslado del resultado")) {
                this.arrPasosHechos = pasosHechos.trasladar;
            }
        },

        /**
         * Runs a step with the form and shows its balances; a step that saves
         * a voucher also says its number. Answers whether it went through.
         */
        async paso(ruta, titulo) {
            const formData = new FormData();
            Object.entries(this.objFiltros).forEach(([clave, valor]) => formData.append(clave, valor));

            this.isLoading = true;
            const objData = await this.post(ruta, formData);
            this.isLoading = false;
            if (!objData) {
                return false;
            }
            if (!objData.status) {
                Swal.fire("Atención!", objData.msg, "warning");
                return false;
            }
            this.strTitulo = titulo;
            this.objReporte = objData;
            this.intFilasVisibles = filasPorTanda;
            this.$refs.contenedor.scrollTop = 0;
            this.$nextTick(() => this.ajustarFilas());
            if (objData.number !== null) {
                Swal.fire("", objData.msg, "success");
            }
            return true;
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
            this.intFilasVisibles = Math.min(this.intFilasVisibles + filas, this.objReporte.balances.length);
            this.$nextTick(() => this.ajustarFilas());
        },

        /** The average height of the rows rendered, used to size the empty row. */
        medirAltoFila() {
            const filas = this.$refs.contenedor.querySelectorAll("tr.fila-saldo");
            if (filas.length === 0) {
                return;
            }
            const alto = (filas[filas.length - 1].getBoundingClientRect().bottom - filas[0].getBoundingClientRect().top) / filas.length;
            if (alto > 0) {
                this.floatAltoFila = alto;
            }
        },

        async post(ruta, formData = new FormData()) {
            try {
                const response = await fetch(urlControlador + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                Swal.fire("Error", "No se pudo completar el cierre de resultados.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
