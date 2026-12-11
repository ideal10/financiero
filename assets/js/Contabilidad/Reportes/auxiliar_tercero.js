/**
 * Contabilidad > Auxiliares > Auxiliar por tercero. The report comes from
 * Controladores/Contabilidad/Reportes/AuxiliarTercero.php, which computes it
 * through App\Accounting\ThirdPartyMovements like the legacy
 * cont-auxiliartercero.php. Opened with ?tercero=&fecha=&fecha2=&cc= (as the
 * screen leaves its URL after Generar) it generates right away.
 */
const urlControlador = base_url + "/Contabilidad/Reportes/AuxiliarTercero";
const urlReporte = base_url + "/contabilidad/reportes/auxiliar-tercero";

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
            strNombreTercero: "",
            objFiltros: {
                tercero: params.get("tercero") ?? "",
                fecha: params.get("fecha") ?? "",
                fecha2: params.get("fecha2") ?? "",
                cc: params.get("cc") ?? "",
            },
            objGenerado: null,
            objReporte: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,

            isModalTerceros: false,
            strBuscarTercero: "",
            arrTerceros: [],
            intBusquedaTerceros: 0,
        };
    },
    computed: {
        /** The entries rendered so far: the whole report is loaded, but long ones are drawn in batches. */
        arrMovimientosVisibles() {
            return this.objReporte ? this.objReporte.entries.slice(0, this.intFilasVisibles) : [];
        },
        hayMasMovimientos() {
            return this.objReporte !== null && this.intFilasVisibles < this.objReporte.entries.length;
        },
        /**
         * Height of the empty row standing in for the rows not rendered yet,
         * so the scrollbar has its final size from the start.
         */
        altoPendiente() {
            return this.hayMasMovimientos ? (this.objReporte.entries.length - this.intFilasVisibles) * this.floatAltoFila : 0;
        },
    },
    async mounted() {
        this.alRedimensionar = () => this.programarAjuste();
        window.addEventListener("resize", this.alRedimensionar);
        await this.getDatos();
        if (new URLSearchParams(window.location.search).has("fecha")) {
            this.generarConValidacion();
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
            if (!contenedor || !pendiente || !this.hayMasMovimientos) {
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

        /** The average height of the rendered rows, used to size the empty row. */
        medirAltoFila() {
            const filas = this.$refs.contenedor.querySelectorAll("tr.fila-movimiento");
            if (filas.length === 0) {
                return;
            }
            const alto = (filas[filas.length - 1].getBoundingClientRect().bottom - filas[0].getBoundingClientRect().top) / filas.length;
            if (alto > 0) {
                this.floatAltoFila = alto;
            }
        },

        /** The cost centers and the name of the third party typed in. */
        async getDatos() {
            const formData = new FormData();
            formData.append("tercero", this.objFiltros.tercero);
            const objData = await this.post("/getDatos", formData);
            if (objData?.status) {
                this.arrCentros = objData.centros;
                this.strNombreTercero = objData.nombre_tercero;
            }
        },

        /**
         * Looks up the name of the third party just typed. As on the legacy
         * screen, which reloaded to look it up, the report shown is cleared,
         * and a third party with no name is warned about.
         */
        async buscarNombre() {
            this.limpiarReporte();
            if (this.objFiltros.tercero === "") {
                this.strNombreTercero = "";
                return;
            }
            await this.getDatos();
            if (this.strNombreTercero === "") {
                Swal.fire("Atención!", "Tercero incorrecto.", "warning");
            }
        },

        /** Generar needs the dates and a third party with a name, as on the legacy screen. */
        generarConValidacion() {
            const { fecha, fecha2 } = this.objFiltros;
            if (fecha === "" || fecha2 === "" || this.strNombreTercero === "") {
                Swal.fire("Atención!", "Falta información para poder generar el auxiliar.", "warning");
                return;
            }
            this.generar();
        },

        async generar() {
            const filtros = { ...this.objFiltros };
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
            window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(filtros).toString());
        },

        limpiarReporte() {
            this.objGenerado = null;
            this.objReporte = null;
        },

        /**
         * The Excel recomputes the report on the server with the filters of
         * the last Generar; the PDF is pdfauxiliarcuentacon.php, shared by
         * every auxiliary screen, which reads the rows from the form. It gets
         * the fields the legacy screen posted: the third party's name as
         * ncuenta (and no cuenta), the name in terceros[] and the dates as
         * dd/mm/aaaa.
         */
        exportar(formato) {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el auxiliar primero.", "warning");
                return;
            }
            if (formato !== "pdf") {
                this.enviar(urlControlador + "/exportar", { ...this.objGenerado, formato });
                return;
            }
            const columna = (campo) => this.objReporte.entries.map((movimiento) => movimiento[campo]);
            const fechaLegacy = (fecha) => fecha.split("-").reverse().join("/");
            const totales = this.objReporte.exported_totals;
            this.enviar(base_url + "/pdfauxiliarcuentacon.php", {
                ncuenta: this.objReporte.third_party_name,
                fecha: fechaLegacy(this.objGenerado.fecha),
                fecha2: fechaLegacy(this.objGenerado.fecha2),
                "fechas[]": columna("date"),
                "tipocomps[]": columna("voucher_type_name"),
                "ncomps[]": columna("voucher_number"),
                "ccs[]": columna("cost_center"),
                "terceros[]": columna("third_party_name"),
                "saldanteriores[]": columna("exported_balance_before"),
                "debitos[]": columna("debit"),
                "creditos[]": columna("credit"),
                "nuevosaldos[]": columna("exported_balance_after"),
                totiniciales: totales.opening_balance,
                sumadebitos: totales.total_debits,
                sumacreditos: totales.total_credits,
                totnuevosaldos: totales.closing_balance,
            });
        },

        /** Posts the fields to a new tab; array values go as repeated fields. */
        enviar(url, campos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = url;
            Object.entries(campos).forEach(([clave, valor]) => {
                (Array.isArray(valor) ? valor : [valor]).forEach((item) => {
                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = clave;
                    input.value = item;
                    form.appendChild(input);
                });
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        /** The voucher of the line in the voucher screen (contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}), in another tab. */
        abrirComprobante(movimiento) {
            const ruta = [movimiento.voucher_category, movimiento.voucher_type, movimiento.voucher_number].map(encodeURIComponent).join("/");
            window.open(base_url + "/contabilidad/procesos/comprobantes/buscar/" + ruta);
        },

        abrirTerceros() {
            this.isModalTerceros = true;
            this.buscarTerceros();
        },

        /** Searches as the user types, once they pause for a moment. */
        buscarAlEscribir() {
            clearTimeout(this.idEsperaBusqueda);
            this.idEsperaBusqueda = setTimeout(() => this.buscarTerceros(), 300);
        },

        /** Lists the third parties matching the search; an answer to an older search is dropped. */
        async buscarTerceros() {
            clearTimeout(this.idEsperaBusqueda);
            const intBusqueda = ++this.intBusquedaTerceros;
            const formData = new FormData();
            formData.append("buscar", this.strBuscarTercero);
            const objData = await this.post("/getTerceros", formData);
            if (intBusqueda !== this.intBusquedaTerceros) {
                return;
            }
            this.arrTerceros = objData?.status ? objData.data : [];
        },

        elegirTercero(tercero) {
            this.limpiarReporte();
            this.objFiltros.tercero = tercero.document;
            this.strNombreTercero = tercero.name;
            this.isModalTerceros = false;
        },

        soloNumeros(valor) {
            return String(valor ?? "").replace(/\D/g, "");
        },

        async post(ruta, formData) {
            try {
                const response = await fetch(urlControlador + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                Swal.fire("Error", "No se pudo consultar el auxiliar.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
