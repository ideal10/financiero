/**
 * Contabilidad > Auxiliares > Auxiliar por tercero y cuenta. The report comes
 * from app/Http/Controllers/Contabilidad/Reportes/AuxiliarTerceroCuentaController.php, which
 * computes it through Modules\Contabilidad\AuxiliarTerceroCuenta like the legacy
 * cont-auxiliartercerocuenta.php. Opened with
 * ?tercero=&cuenta=&cuenta2=&fecha=&fecha2= (as the legacy links do, through
 * cont-auxiliartercerocuenta.php) it generates right away.
 */
import { filtrosReporte } from "./filtros_reporte.js";

const urlControlador = base_url + "/Contabilidad/Reportes/AuxiliarTerceroCuenta";
const urlReporte = base_url + "/contabilidad/reportes/auxiliar-tercero-cuenta";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

const app = {
    mixins: [filtrosReporte],
    avisos: {
        inicial: "Escoja el tercero, las cuentas y el periodo, y pulse Generar.",
        generado: "Doble clic en el número de un comprobante para abrirlo.",
        exportaciones: ", el Excel y el CSV",
    },
    data() {
        const params = new URLSearchParams(window.location.search);
        return {
            isLoading: false,
            arrCentros: [],
            objNombres: { tercero: "", cuenta: "", cuenta2: "" },
            objFiltros: {
                tercero: params.get("tercero") ?? "",
                cuenta: params.get("cuenta") ?? "",
                cuenta2: params.get("cuenta2") ?? "",
                fecha: params.get("fecha") ?? "",
                fecha2: params.get("fecha2") ?? "",
                cc: params.get("cc") ?? "",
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

        /** The cost centers and the names of the third party and the accounts typed in. */
        async getDatos() {
            const formData = new FormData();
            ["tercero", "cuenta", "cuenta2"].forEach((campo) => formData.append(campo, this.objFiltros[campo]));
            const objData = await this.post("/getDatos", formData);
            if (objData?.status) {
                this.arrCentros = objData.centros;
                this.objNombres = { tercero: objData.nombre_tercero, cuenta: objData.nombre_cuenta, cuenta2: objData.nombre_cuenta2 };
            }
        },

        /**
         * Looks up the name of the field just typed. As on the legacy screen,
         * leaving a filled field regenerates the report when the dates are
         * there, and a third party or an account with no name is warned about.
         */
        async buscarNombre(campo) {
            if (this.objFiltros[campo] === "") {
                this.objNombres[campo] = "";
                return;
            }
            await this.getDatos();
            if (this.objFiltros.fecha !== "" && this.objFiltros.fecha2 !== "") {
                await this.generar();
            }
            if (this.objNombres[campo] === "") {
                Swal.fire("Atención!", campo === "tercero" ? "Tercero incorrecto." : "Cuenta incorrecta.", "warning");
            }
        },

        /** The Generar button needs the dates and both accounts, as on the legacy screen. */
        generarConValidacion() {
            const { fecha, fecha2, cuenta, cuenta2 } = this.objFiltros;
            if (fecha === "" || fecha2 === "" || cuenta === "" || cuenta2 === "") {
                Swal.fire("Atención!", "Falta información para poder generar el auxiliar.", "warning");
                return;
            }
            this.generar();
        },

        /** The filters as the controller reads them. */
        filtros() {
            return { ...this.objFiltros };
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

        /** The Excel and the CSV recompute the report on the server with the filters of the last Generar. */
        exportar(formato) {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el auxiliar primero.", "warning");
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

        /** The voucher of the line in the voucher screen (contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}), in another tab. */
        abrirComprobante(movimiento) {
            const ruta = [movimiento.voucher_category, movimiento.voucher_type, movimiento.voucher_number].map(encodeURIComponent).join("/");
            window.open(base_url + "/contabilidad/procesos/comprobantes/buscar/" + ruta);
        },

                abrirCuentas(campo) {
            this.strCampoCuenta = campo;
            this.isModalCuentas = true;
            this.buscarCuentas();
        },

        abrirTerceros() {
            this.isModalTerceros = true;
            this.buscarTerceros();
        },

        /** Searches as the user types, once they pause for a moment. */
        buscarAlEscribir(lista) {
            clearTimeout(this.idEsperaBusqueda);
            this.idEsperaBusqueda = setTimeout(() => (lista === "cuentas" ? this.buscarCuentas() : this.buscarTerceros()), 300);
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

        elegirCuenta(cuenta) {
            this.objFiltros[this.strCampoCuenta] = cuenta.code;
            this.objNombres[this.strCampoCuenta] = cuenta.name;
            this.isModalCuentas = false;
        },

        elegirTercero(tercero) {
            this.objFiltros.tercero = tercero.document;
            this.objNombres.tercero = tercero.name;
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
