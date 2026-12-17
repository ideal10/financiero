/**
 * Contabilidad > Herramientas > Estado comprobantes > Comparación > Comparar
 * ingresos liquidación - recaudo transferencia o ingresos internos,
 * liquidación ingresos - recibos de caja, obligación - egresos, egresos -
 * obligación, nómina - egresos hasta 2025 y nómina - egresos 2026: one script
 * for the six screens, told apart by the source (`fuente`) the view leaves in
 * #fuente-comparacion. The report comes from
 * app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararDocumentoOrigenController.php,
 * which computes it through Modules\Contabilidad\ComparacionDocumentoOrigen like the
 * legacy cont-comparacion-*.php pages, and exports it to Excel with the
 * filters of the last Comparar. Opened with ?fecha=&fecha2=&cuenta= (as the
 * screen leaves its URL after Comparar) it compares right away.
 */
import { exportarFiltros } from "./reporte_comprobantes.js";

const urlControlador = base_url + "/Contabilidad/Herramientas/EstadoComprobantes/CompararDocumentoOrigen";
const elementoFuente = document.getElementById("fuente-comparacion");
const fuente = elementoFuente.value;
const urlReporte = elementoFuente.dataset.url;
const primerTipo = elementoFuente.dataset.primerTipo;

/** The row colour of each status (css/style.css): the legacy pink of a movement that is neither a settlement nor a disbursement of payroll. */
const clasesEstado = {
    other_type: "row-status status-purple",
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
                cuenta: params.get("cuenta") ?? "",
                agrupado: params.get("agrupado") === "1",
                tipoB: params.get("tipoB") ?? primerTipo,
            },
            strNombreCuenta: "",
            arrDocumentos: null,
            objGenerado: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,
            objResaltadas: {},
            isModalCuentas: false,
            strBuscarCuenta: "",
            arrCuentas: [],
            intBusquedaCuentas: 0,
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
        /** The position of the first row of each id ({tipo}_{número}), which is the one the legacy highlighting reached by its id. */
        mapaPrimerIndice() {
            const mapa = new Map();
            (this.arrDocumentos ?? []).forEach((fila, index) => {
                if (!mapa.has(fila.row_id)) {
                    mapa.set(fila.row_id, index);
                }
            });
            return mapa;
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
        if (this.objFiltros.cuenta !== "" && new URLSearchParams(window.location.search).has("fecha")) {
            this.generar();
        }
    },
    beforeUnmount() {
        window.removeEventListener("resize", this.alRedimensionar);
    },
    methods: {
        /** Shared text formatter (funciones_generales.js), so the table does not show everything in capitals. */
        textoOracion,

        /** The row classes of a status; none for the rows with none. */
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

        /** The legacy default dates (January 1 of this year and today) for the empty ones, and the name of the account of the URL. */
        async getDatos() {
            const formData = new FormData();
            formData.append("cuenta", this.objFiltros.cuenta);
            const objData = await this.post("/getDatos", formData);
            if (objData?.status) {
                this.objFiltros.fecha ||= objData.fecha;
                this.objFiltros.fecha2 ||= objData.fecha2;
                this.strNombreCuenta = objData.nombre_cuenta;
            }
        },

        async buscarNombreCuenta() {
            if (this.objFiltros.cuenta === "") {
                this.strNombreCuenta = "";
                return;
            }
            const formData = new FormData();
            formData.append("cuenta", this.objFiltros.cuenta);
            const objData = await this.post("/getDatos", formData);
            this.strNombreCuenta = objData?.status ? objData.nombre_cuenta : "";
            if (this.strNombreCuenta === "") {
                Swal.fire("Atención!", "Cuenta no disponible.", "warning");
            }
        },

        /** The filters as the controller reads them. */
        filtros() {
            return { ...this.objFiltros, agrupado: this.objFiltros.agrupado ? "1" : "0", fuente };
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
            if (this.objFiltros.cuenta === "") {
                Swal.fire("Error!", "Se debe ingresar la Cuenta", "error");
                return;
            }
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
            this.arrDocumentos = objData.data;
            this.strNombreCuenta = objData.account_name;
            this.objGenerado = filtros;
            this.objResaltadas = {};
            this.intFilasVisibles = filasPorTanda;
            this.$refs.contenedor.scrollTop = 0;
            this.$nextTick(() => this.ajustarFilas());
            const { fuente: _fuente, ...visibles } = filtros;
            window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(visibles).toString());
        },

        /** The Excel of the last Comparar, in a new tab. */
        exportar() {
            exportarFiltros(urlControlador + "/exportar", this.objGenerado);
        },

        /**
         * The legacy highlighting of the crossed vouchers: the pointer over
         * the cell of their numbers highlights the row with the id the page
         * computed for it, and leaving it clears the row of the id the page
         * computed for that (they differ in the legacy page of the receipts
         * of an ICA recognition).
         */
        resaltarCruzados(fila, entra) {
            const id = entra ? fila.hover_on : fila.hover_off;
            const index = this.mapaPrimerIndice.get(id);
            if (index === undefined) {
                return;
            }
            if (entra) {
                this.objResaltadas[index] = true;
            } else {
                delete this.objResaltadas[index];
            }
        },

        /** The payroll screens: a click on a settlement highlights, or clears, the disbursements it was compared with. */
        alternarCruzados(fila) {
            fila.toggle_ids.forEach((id) => {
                const index = this.mapaPrimerIndice.get(id);
                if (index === undefined) {
                    return;
                }
                if (this.objResaltadas[index]) {
                    delete this.objResaltadas[index];
                } else {
                    this.objResaltadas[index] = true;
                }
            });
        },

        /**
         * The movement's voucher in the voucher screen
         * (contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}),
         * in another tab; nothing when the voucher type has no category.
         */
        abrirComprobante(fila) {
            if (fila.voucher_category === "") {
                return;
            }
            const ruta = [fila.voucher_category, fila.voucher_type_code, fila.voucher_number].map(encodeURIComponent).join("/");
            window.open(base_url + "/contabilidad/procesos/comprobantes/buscar/" + ruta);
        },

        abrirCuentas() {
            this.isModalCuentas = true;
            this.buscarCuentas();
        },

        /** Searches as the user types, once they pause for a moment. */
        buscarCuentasAlEscribir() {
            clearTimeout(this.idEsperaBusqueda);
            this.idEsperaBusqueda = setTimeout(() => this.buscarCuentas(), 300);
        },

        /** Lists the accounts matching the search; an answer to an older search is dropped. */
        async buscarCuentas() {
            clearTimeout(this.idEsperaBusqueda);
            const intBusqueda = ++this.intBusquedaCuentas;
            const formData = new FormData();
            formData.append("buscar", this.strBuscarCuenta);
            const objData = await this.post("/getCuentas", formData);
            if (intBusqueda !== this.intBusquedaCuentas) {
                return;
            }
            this.arrCuentas = objData?.status ? objData.data : [];
        },

        elegirCuenta(cuenta) {
            this.objFiltros.cuenta = cuenta.code;
            this.strNombreCuenta = cuenta.name;
            this.isModalCuentas = false;
        },

        soloNumeros(valor) {
            return String(valor ?? "").replace(/\D/g, "");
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
