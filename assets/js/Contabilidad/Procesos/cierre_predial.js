/**
 * Contabilidad > Procesos > Cierre predial y bomberil. The balances and the
 * voucher come from app/Http/Controllers/Contabilidad/Procesos/CierrePredialController.php,
 * which computes them through Modules\Contabilidad\CierrePredial like the
 * legacy cont-cierrepredial.php.
 *
 * Generar shows the balances of the urban property tax, rural property tax
 * and fire levy issuing accounts; Contabilizar (after Generar, with a
 * confirmation) saves the transfer voucher. Changing the fiscal year or the
 * cost center starts over. As in the legacy page, nothing stops saving the
 * transfer again, and the server computes every saved voucher again.
 */
const urlControlador = base_url + "/Contabilidad/Procesos/CierrePredial";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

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
            /** The legacy oculto2: false at first and true after Generar. */
            isGenerado: false,
            arrPasosHechos: [],
            objReporte: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,
        };
    },
    computed: {
        /**
         * The table as the legacy page laid it out: each issuing account as a
         * title row with its balances under it, the property tax totals under
         * the urban and rural sections and the fire levy totals at the end.
         */
        arrFilas() {
            if (!this.objReporte) {
                return [];
            }
            const filas = [];
            this.objReporte.sections.forEach((seccion, index) => {
                filas.push({ tipo: "cuenta", account: seccion.account, account_name: seccion.account_name });
                seccion.balances.forEach((saldo) => filas.push({ tipo: "saldo", ...saldo }));
                if (index === 1) {
                    filas.push({ tipo: "total", titulo: "Totales predial:", ...this.objReporte.property_tax_totals });
                }
            });
            filas.push({ tipo: "total", titulo: "Totales bomberil:", ...this.objReporte.fire_levy_totals });
            return filas;
        },
        intSaldos() {
            return this.objReporte ? this.objReporte.sections.reduce((total, seccion) => total + seccion.balances.length, 0) : 0;
        },
        /** The rows rendered so far: the whole transfer is loaded, but long ones are drawn in batches. */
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
            this.isGenerado = false;
            this.arrPasosHechos = [];
        },

        hayFiltros() {
            if (this.objFiltros.vigencia === "" || this.objFiltros.cc === "") {
                Swal.fire("Atención!", "Se debe ingresar vigencia y Centro de Costos", "warning");
                return false;
            }
            return true;
        },

        async generar() {
            if (!this.hayFiltros()) {
                return;
            }
            if (await this.paso("/getTraslado")) {
                this.isGenerado = true;
                this.arrPasosHechos = ["generar"];
            }
        },

        async contabilizar() {
            if (!this.hayFiltros()) {
                return;
            }
            if (!this.isGenerado) {
                Swal.fire("Atención!", 'Se debe "Generar" primero', "warning");
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Está seguro de guardar?",
                text: "Se guardará el comprobante de traslado de saldos predial y bomberil de la vigencia " + this.objFiltros.vigencia + ".",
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
            if (await this.paso("/guardarTraslado")) {
                this.arrPasosHechos = ["generar", "contabilizar"];
            }
        },

        /**
         * Runs the transfer with the form and shows its balances; saving also
         * says the voucher number. Answers whether it went through.
         */
        async paso(ruta) {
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
            this.intFilasVisibles = Math.min(this.intFilasVisibles + filas, this.arrFilas.length);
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
                Swal.fire("Error", "No se pudo completar el cierre predial y bomberil.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
