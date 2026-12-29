/**
 * Contabilidad > Auxiliares > Auxiliar de varias cuentas. The report comes
 * from app/Http/Controllers/Contabilidad/Reportes/AuxiliarCuentasController.php, which computes
 * it through Modules\Contabilidad\AuxiliarCuentas like the legacy
 * cont-auxiliarcuentas.php. Opened with ?cuenta=&cuenta2=&fecha=&fecha2= it
 * generates right away.
 */
import { filtrosReporte } from "./filtros_reporte.js";

const urlControlador = base_url + "/Contabilidad/Reportes/AuxiliarCuentas";
const urlReporte = base_url + "/contabilidad/reportes/auxiliar-cuentas";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const app = {
    mixins: [filtrosReporte],
    avisos: {
        inicial: "Escoja las cuentas y el periodo, y pulse Generar.",
        generado: "Doble clic en el número de un comprobante para abrirlo.",
        exportaciones: " y el Excel",
    },
    data() {
        const params = new URLSearchParams(window.location.search);
        const hoy = new Date();
        return {
            isLoading: false,
            arrCentros: [],
            objNombres: { cuenta: "", cuenta2: "" },
            objFiltros: {
                cuenta: params.get("cuenta") ?? "",
                cuenta2: params.get("cuenta2") ?? "",
                fecha: params.get("fecha") ?? hoy.getFullYear() + "-01-01",
                fecha2: params.get("fecha2") ?? ymd(hoy),
                cc: params.get("cc") ?? "",
                // Every box starts unchecked, as on the legacy screen.
                consolidado: params.get("consolidado") === "1",
                resumido: params.get("resumido") === "1",
                sin_reversion: params.get("sin_reversion") === "1",
            },
            objGenerado: null,
            objReporte: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,

            isModalCuentas: false,
            strCampoCuenta: "",
            strBuscarCuenta: "",
            arrCuentas: [],
            intBusquedaCuentas: 0,
        };
    },
    computed: {
        /** The entries, each account's preceded by a row with the account and its name, as on the legacy screen. */
        arrFilas() {
            const filas = [];
            (this.objReporte?.accounts ?? []).forEach((cuenta) => {
                filas.push({ esCuenta: true, account: cuenta.account, name: cuenta.name });
                filas.push(...cuenta.entries);
            });
            return filas;
        },
        /** The rows rendered so far: the whole report is loaded, but long ones are drawn in batches. */
        arrFilasVisibles() {
            return this.arrFilas.slice(0, this.intFilasVisibles);
        },
        hayMasFilas() {
            return this.intFilasVisibles < this.arrFilas.length;
        },
        /**
         * Height of the empty row standing in for the rows not rendered yet,
         * so the scrollbar has its final size from the start and does not jump
         * back each time a batch is added.
         */
        altoPendiente() {
            return this.hayMasFilas ? (this.arrFilas.length - this.intFilasVisibles) * this.floatAltoFila : 0;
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
         * Renders the rows down to the visible part of the table, plus a
         * margin. The rows already rendered stay, so a jump with the
         * scrollbar renders everything above the new position at once.
         */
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

        /** The cost centers and the names of the accounts typed in. */
        async getDatos() {
            const formData = new FormData();
            ["cuenta", "cuenta2"].forEach((campo) => formData.append(campo, this.objFiltros[campo]));
            const objData = await this.post("/getDatos", formData);
            if (objData?.status) {
                this.arrCentros = objData.centros;
                this.objNombres = { cuenta: objData.nombre_cuenta, cuenta2: objData.nombre_cuenta2 };
            }
        },

        /**
         * Looks up the name of the account just typed and warns when it has
         * none. As on the legacy screen, leaving the initial account generates
         * the report.
         */
        async buscarNombre(campo) {
            if (this.objFiltros[campo] === "") {
                this.objNombres[campo] = "";
                return;
            }
            await this.getDatos();
            if (this.objNombres[campo] === "") {
                Swal.fire("Atención!", "Cuenta incorrecta.", "warning");
                return;
            }
            if (campo === "cuenta" && this.objFiltros.cuenta2 !== "") {
                this.generar();
            }
        },

        /** The filters as the controller reads them (see Modules\Contabilidad\AuxiliarCuentas\AuxiliarCuentasRequest). */
        filtros() {
            const bandera = (valor) => (valor ? "1" : "0");
            return {
                ...this.objFiltros,
                consolidado: bandera(this.objFiltros.consolidado),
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
            this.objReporte = objData.data;
            this.intFilasVisibles = filasPorTanda;
            this.$refs.contenedor.scrollTop = 0;
            this.$nextTick(() => this.ajustarFilas());
            window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(filtros).toString());
        },

        /** The Excel recomputes the report on the server with the filters of the last Generar. */
        exportar() {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el auxiliar primero.", "warning");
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

        /** The voucher of the line in the voucher screen (contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}), in another tab. */
        abrirComprobante(movimiento) {
            const ruta = [movimiento.voucher_category, movimiento.voucher_type_code, movimiento.voucher_number].map(encodeURIComponent).join("/");
            window.open(base_url + "/contabilidad/procesos/comprobantes/buscar/" + ruta);
        },

        abrirCuentas(campo) {
            this.strCampoCuenta = campo;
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
            this.objFiltros[this.strCampoCuenta] = cuenta.code;
            this.objNombres[this.strCampoCuenta] = cuenta.name;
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
