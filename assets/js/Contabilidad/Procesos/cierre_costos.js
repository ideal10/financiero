/**
 * Contabilidad > Procesos > Cierre de costos. The balances and the vouchers
 * come from app/Http/Controllers/Contabilidad/Procesos/CierreCostosController.php, which
 * computes them through Modules\Contabilidad\CierreCostos like the legacy
 * cont-cierrecostos.php.
 *
 * The buttons keep the rules of the legacy page: Generar shows the balances
 * to close; Cerrar cuentas (after Generar, with a confirmation) saves the
 * closing voucher; Calcular resultado and Trasladar resultado show and save
 * the transfer of the closing accounts, at any time, the second without a
 * confirmation. Every step needs the fiscal year and the month, and
 * changing either has to be generated again. As in the legacy page, nothing
 * stops saving a step twice, and the server computes every saved voucher
 * again.
 */
const urlControlador = base_url + "/Contabilidad/Procesos/CierreCostos";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

const app = {
    data() {
        return {
            isLoading: false,
            arrVigencias: [],
            arrMeses: [],
            objFiltros: {
                vigencia: "",
                mes: "",
            },
            /** The legacy oculto2: whether Generar ran for the fiscal year and month chosen. */
            isGenerado: false,
            /** The buttons of the steps done, painted green. */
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
                this.arrMeses = objData.meses;
                if (this.arrVigencias.length === 0) {
                    Swal.fire("Atención!", "Su usuario no tiene una vigencia asignada.", "warning");
                }
            }
        },

        /** A new fiscal year or month has to be generated again. */
        reiniciar() {
            this.isGenerado = false;
            this.arrPasosHechos = [];
        },

        /** Whether the fiscal year and the month are chosen; warns when not. */
        hayFiltros() {
            if (this.objFiltros.vigencia === "" || this.objFiltros.mes === "") {
                Swal.fire("Atención!", "Debe ingresar Vigencia y Mes Inicial", "warning");
                return false;
            }
            return true;
        },

        /** Paints the step's button green. */
        marcarPaso(paso) {
            if (!this.arrPasosHechos.includes(paso)) {
                this.arrPasosHechos = [...this.arrPasosHechos, paso];
            }
        },

        async generar() {
            if (!this.hayFiltros()) {
                return;
            }
            if (await this.paso("/getCierre", "Resultados cierre")) {
                this.isGenerado = true;
                this.marcarPaso("generar");
            }
        },

        async cerrarCuentas() {
            if (!this.hayFiltros()) {
                return;
            }
            if (!this.isGenerado) {
                Swal.fire("Atención!", 'Se debe "Generar" primero', "warning");
                return;
            }
            const nombreMes = this.arrMeses.find((mes) => String(mes.number) === this.objFiltros.mes)?.name ?? this.objFiltros.mes;
            const confirmacion = await Swal.fire({
                title: "¿Está seguro de guardar?",
                text: "Se guardará el comprobante de cierre de costos de " + textoOracion(nombreMes).toLowerCase() + " de " + this.objFiltros.vigencia + ".",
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
                this.marcarPaso("cerrar");
            }
        },

        async calcularResultado() {
            if (!this.hayFiltros()) {
                return;
            }
            if (await this.paso("/getTraslado", "Traslado de las cuentas de cierre")) {
                this.marcarPaso("calcular");
            }
        },

        /** Saves right away, without a confirmation, as the legacy page did. */
        async trasladarResultado() {
            if (!this.hayFiltros()) {
                return;
            }
            if (await this.paso("/guardarTraslado", "Traslado de las cuentas de cierre")) {
                this.marcarPaso("trasladar");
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
                Swal.fire("Error", "No se pudo completar el cierre de costos.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
