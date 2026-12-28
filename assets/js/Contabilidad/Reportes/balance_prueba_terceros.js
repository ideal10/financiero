/**
 * Contabilidad > Auxiliares > Balance de prueba por tercero. The numbers come
 * from app/Http/Controllers/Contabilidad/Reportes/BalancePruebaTercerosController.php, which
 * computes them through Modules\Contabilidad\BalancePruebaTerceros like the
 * legacy cont-balanceportercero.php. Under each account at the report's level
 * go its third parties. A double click on an auxiliary account opens its
 * ledger with the same period. Opened with ?nivel=&fecha=&fecha2=... it
 * generates right away.
 */
import { SelectorMultiple } from "../../Presupuesto/Reportes/Ejecuciones/selector_multiple.js";
import { filtrosReporte } from "./filtros_reporte.js";

const urlControlador = base_url + "/Contabilidad/Reportes/BalancePruebaTerceros";
const urlReporte = base_url + "/contabilidad/reportes/balance-prueba-terceros";
const urlAuxiliar = base_url + "/contabilidad/reportes/auxiliar-cuenta";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const app = {
    components: { SelectorMultiple },
    mixins: [filtrosReporte],
    avisos: {
        inicial: "Escoja el nivel, el periodo y las cuentas, y pulse Generar. Sin las dos cuentas, salen todas.",
        generado: "Doble clic en una cuenta auxiliar para abrir su auxiliar con el mismo periodo.",
        exportaciones: ", el PDF, el Excel y el CSV",
    },
    data() {
        const params = new URLSearchParams(window.location.search);
        const hoy = new Date();
        return {
            isLoading: false,
            arrNiveles: [],
            arrCentros: [],
            arrCentrosElegidos: (params.get("centros") ?? "").split(",").filter((centro) => centro !== ""),
            objFiltros: {
                nivel: params.get("nivel") ?? "1",
                fecha: params.get("fecha") ?? hoy.getFullYear() + "-01-01",
                fecha2: params.get("fecha2") ?? ymd(hoy),
                cuenta1: params.get("cuenta1") ?? "",
                cuenta2: params.get("cuenta2") ?? "",
            },
            objGenerado: null,
            arrLineas: [],
            objTotales: null,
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
        /** The cost centers as SelectorMultiple reads them. */
        arrOpcionesCentros() {
            return this.arrCentros.map((centro) => ({ codigo: centro.code, nombre: centro.name }));
        },
        intCuentas() {
            return this.arrLineas.length;
        },
        /** Each account, and right after it its third parties, as on the legacy screen. */
        arrFilas() {
            const filas = [];
            this.arrLineas.forEach((linea) => {
                filas.push(linea);
                linea.third_parties.forEach((tercero) => filas.push({ esTercero: true, ...tercero }));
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
            const filas = this.$refs.contenedor.querySelectorAll("tr.fila-balance");
            if (filas.length === 0) {
                return;
            }
            const alto = (filas[filas.length - 1].getBoundingClientRect().bottom - filas[0].getBoundingClientRect().top) / filas.length;
            if (alto > 0) {
                this.floatAltoFila = alto;
            }
        },

        async getDatos() {
            const objData = await this.post("/getDatos", new FormData());
            if (objData?.status) {
                this.arrNiveles = objData.niveles;
                this.arrCentros = objData.centros;
            }
        },

        /** The filters as the controller reads them (see Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosRequest). */
        filtros() {
            return {
                ...this.objFiltros,
                centros: [...this.arrCentrosElegidos].sort().join(","),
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
            this.arrLineas = objData.lines;
            this.objTotales = objData.totals;
            this.intFilasVisibles = filasPorTanda;
            this.$refs.contenedor.scrollTop = 0;
            this.$nextTick(() => this.ajustarFilas());
            const params = new URLSearchParams(Object.entries(filtros).filter(([, valor]) => valor !== ""));
            window.history.replaceState(null, "", urlReporte + "?" + params.toString());
        },

        /** The PDF, the Excel or the CSV, recomputed on the server with the filters of the last Generar. */
        exportar(formato) {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el balance primero.", "warning");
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

        /** Opens an auxiliary account's ledger with the report's period, as the legacy screen did. */
        abrirAuxiliar(linea) {
            if (!linea.auxiliary || !this.objGenerado) {
                return;
            }
            const params = new URLSearchParams({ cuenta: linea.code, fecha: this.objGenerado.fecha, fecha2: this.objGenerado.fecha2 });
            window.open(urlAuxiliar + "?" + params.toString());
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
                Swal.fire("Error", "No se pudo consultar el balance.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
