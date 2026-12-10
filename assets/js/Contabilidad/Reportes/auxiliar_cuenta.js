/**
 * Contabilidad > Auxiliares > Auxiliar por cuenta. The ledger comes from
 * Controladores/Contabilidad/Reportes/AuxiliarCuenta.php, which computes it
 * through App\Accounting\AccountLedger like the legacy cont-auxiliarcuenta.php.
 * Opened with ?cuenta=&fecha=&fecha2= (as the trial balance and the legacy
 * links do, through cont-auxiliarcuenta.php) it generates right away.
 */
const urlControlador = base_url + "/Contabilidad/Reportes/AuxiliarCuenta";
const urlReporte = base_url + "/contabilidad/reportes/auxiliar-cuenta";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        const hoy = new Date();
        // Resumido and Sin reversión start checked, as the legacy screen did.
        const marcado = (clave, porDefecto) => (params.has(clave) ? params.get(clave) === "1" : porDefecto);
        return {
            isLoading: false,
            arrCentros: [],
            strNombreCuenta: "",
            objFiltros: {
                cuenta: params.get("cuenta") ?? "",
                fecha: params.get("fecha") ?? hoy.getFullYear() + "-01-01",
                fecha2: params.get("fecha2") ?? ymd(hoy),
                cc: params.get("cc") ?? "",
                consolidado: marcado("consolidado", false),
                cierre: marcado("cierre", false),
                resumido: marcado("resumido", true),
                sin_reversion: marcado("sin_reversion", true),
            },
            objGenerado: null,
            objReporte: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,

            isModalCuentas: false,
            strBuscarCuenta: "",
            arrCuentas: [],
            intBusquedaCuentas: 0,
        };
    },
    computed: {
        /** The entries rendered so far: the whole ledger is loaded, but long ones are drawn in batches. */
        arrMovimientosVisibles() {
            return this.objReporte ? this.objReporte.entries.slice(0, this.intFilasVisibles) : [];
        },
        hayMasMovimientos() {
            return this.objReporte !== null && this.intFilasVisibles < this.objReporte.entries.length;
        },
        /**
         * Height of the empty row standing in for the entries not rendered yet,
         * so the scrollbar has its final size from the start and does not jump
         * back each time a batch is added.
         */
        altoPendiente() {
            return this.hayMasMovimientos ? (this.objReporte.entries.length - this.intFilasVisibles) * this.floatAltoFila : 0;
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

        /**
         * Renders the entries down to the visible part of the table, plus a
         * margin. The rows already rendered stay, so a jump with the
         * scrollbar renders everything above the new position at once.
         */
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

        /** The average height of the rendered entries, used to size the empty row. */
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

        async getDatos() {
            const formData = new FormData();
            formData.append("cuenta", this.objFiltros.cuenta);
            const objData = await this.post("/getDatos", formData);
            if (objData?.status) {
                this.arrCentros = objData.centros;
                this.strNombreCuenta = objData.nombre_cuenta;
            }
        },

        async buscarNombreCuenta() {
            if (this.objFiltros.cuenta === "") {
                this.strNombreCuenta = "";
                return;
            }
            await this.getDatos();
            if (this.strNombreCuenta === "") {
                Swal.fire("Atención!", "Cuenta incorrecta.", "warning");
            }
        },

        /** The filters as the controller reads them (see App\Accounting\AccountLedger\AccountLedgerRequest). */
        filtros() {
            const bandera = (valor) => (valor ? "1" : "0");
            return {
                ...this.objFiltros,
                consolidado: bandera(this.objFiltros.consolidado),
                cierre: bandera(this.objFiltros.cierre),
                resumido: bandera(this.objFiltros.resumido),
                sin_reversion: bandera(this.objFiltros.sin_reversion),
            };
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
            this.objReporte = objData;
            this.intFilasVisibles = filasPorTanda;
            this.$refs.contenedor.scrollTop = 0;
            this.$nextTick(() => this.ajustarFilas());
            this.strNombreCuenta = objData.account_name;
            window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(filtros).toString());
        },

        /**
         * The Excel exports recompute the ledger on the server; the PDF is
         * pdfauxiliarcuentacon.php, shared by every auxiliary screen, which
         * reads the rows from the form.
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
            const reporte = this.objReporte;
            const columna = (campo) => reporte.entries.map((movimiento) => movimiento[campo]);
            this.enviar(base_url + "/pdfauxiliarcuentacon.php", {
                cuenta: reporte.account,
                ncuenta: reporte.account_name,
                fecha: this.objGenerado.fecha,
                fecha2: this.objGenerado.fecha2,
                "fechas[]": columna("date"),
                "tipocomps[]": columna("voucher_type_name"),
                "ncomps[]": columna("voucher_number"),
                "ccs[]": columna("cost_center"),
                "terceros[]": columna("third_party"),
                "nterceros[]": columna("third_party_name"),
                "saldanteriores[]": columna("exported_balance_before"),
                "debitos[]": columna("debit"),
                "creditos[]": columna("credit"),
                "nuevosaldos[]": columna("exported_balance_after"),
                totiniciales: reporte.exported_totals.opening_balance,
                sumadebitos: reporte.exported_totals.total_debits,
                sumacreditos: reporte.exported_totals.total_credits,
                totnuevosaldos: reporte.exported_totals.closing_balance,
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

        /** The Auxiliar por cuenta y tercero of the account, with the period. */
        abrirCuentaTercero() {
            const params = new URLSearchParams({ cuenta: this.objFiltros.cuenta, cuenta2: this.objFiltros.cuenta, fecha: this.objFiltros.fecha, fecha2: this.objFiltros.fecha2 });
            window.open(base_url + "/contabilidad/reportes/auxiliar-cuenta-tercero?" + params.toString());
        },

        /** The voucher of the line in the voucher screen (contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}), in another tab. */
        abrirComprobante(movimiento) {
            const ruta = [movimiento.voucher_category, movimiento.voucher_type_code, movimiento.voucher_number].map(encodeURIComponent).join("/");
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
                Swal.fire("Error", "No se pudo consultar el auxiliar.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
