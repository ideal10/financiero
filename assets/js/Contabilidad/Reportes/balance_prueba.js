/**
 * Contabilidad > Reportes > Balance de prueba. The numbers come from
 * app/Http/Controllers/Contabilidad/Reportes/BalancePruebaController.php, which computes them
 * through Modules\Contabilidad\BalancePrueba like the legacy cont-balancepruebanicsp.php.
 * A double click on an auxiliary account (the only kind with a ledger)
 * opens its ledger with the same period and the filters the ledger has.
 */
import Multiselect from "../../Components/multiselect/multiselect.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";

const urlControlador = base_url + "/Contabilidad/Reportes/BalancePrueba";
const urlReporte = base_url + "/contabilidad/reportes/balance-prueba";
const urlAuxiliar = base_url + "/contabilidad/reportes/auxiliar-cuenta";

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const app = {
    components: {
        multiselect: Multiselect,
        "multiselect-option": MultiselectOption,
    },
    data() {
        const params = new URLSearchParams(window.location.search);
        const hoy = new Date();
        return {
            isLoading: false,
            isFiltrosOcultos: false,
            arrNiveles: [],
            arrCentros: [],
            arrExternos: [],
            arrCentrosElegidos: (params.get("centros") ?? "").split(",").filter((centro) => centro !== ""),
            objFiltros: {
                nivel: params.get("nivel") ?? "1",
                fecha: params.get("fecha") ?? hoy.getFullYear() + "-01-01",
                fecha2: params.get("fecha2") ?? ymd(hoy),
                cuenta1: params.get("cuenta1") ?? "",
                cuenta2: params.get("cuenta2") ?? "",
                origen: params.get("origen") ?? "entidad",
                externo: params.get("externo") ?? "",
                cierre: params.get("cierre") === "1",
                sin_reversion: params.get("sin_reversion") !== "0",
            },
            objGenerado: null,
            arrLineas: [],
            objTotales: null,

            isModalCuentas: false,
            strCampoCuenta: "",
            strBuscarCuenta: "",
            arrCuentas: [],
            idEsperaBusqueda: null,
            intBusquedaCuentas: 0,
        };
    },
    computed: {
        /** A filter changed since the balance was generated: the table, the PDF and the Excel still use the old ones. */
        isDesactualizado() {
            return this.objGenerado !== null && JSON.stringify(this.filtros()) !== JSON.stringify(this.objGenerado);
        },
        strAviso() {
            if (this.isDesactualizado) {
                return "Cambió los filtros: la tabla, el PDF y el Excel siguen con los anteriores. Pulse Generar para actualizarlos.";
            }
            return this.objGenerado
                ? "Doble clic en una cuenta auxiliar para abrir su auxiliar con el mismo periodo."
                : "Escoja el nivel, el periodo y las cuentas, y pulse Generar. Sin cuentas, salen todas.";
        },
    },
    async mounted() {
        await this.getDatos();
        if (new URLSearchParams(window.location.search).has("fecha")) {
            this.generar();
        }
    },
    methods: {
        /** Shared text formatters (funciones_generales.js), so the tables do not show everything in capitals. */
        textoOracion,
        textoNombrePropio,

        /** d/m/Y of a Y-m-d date. */
        fechaDmy: (fecha) => fecha.split("-").reverse().join("/"),

        async getDatos() {
            const objData = await this.post("/getDatos", new FormData());
            if (objData?.status) {
                this.arrNiveles = objData.niveles;
                this.arrCentros = objData.centros;
                this.arrExternos = objData.externos;
            }
        },

        /** Where the numbers come from: the entity's own base, the network's (Agregado) or one external entity's. */
        elegirOrigen(origen) {
            this.objFiltros.origen = origen;
            if (origen === "externo" && this.arrExternos.length === 0) {
                Swal.fire("Atención!", "No hay entidades externas configuradas en la red de entidades.", "warning");
            }
        },

        /** The filters as the controller reads them (see Modules\Contabilidad\BalancePrueba\BalancePruebaRequest). */
        filtros() {
            return {
                ...this.objFiltros,
                cierre: this.objFiltros.cierre ? "1" : "0",
                sin_reversion: this.objFiltros.sin_reversion ? "1" : "0",
                centros: this.objFiltros.origen === "entidad" ? this.arrCentrosElegidos.join(",") : "",
                externo: this.objFiltros.origen === "externo" ? this.objFiltros.externo : "",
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
            const params = new URLSearchParams(Object.entries(filtros).filter(([, valor]) => valor !== "" && valor !== "0"));
            window.history.replaceState(null, "", urlReporte + "?" + params.toString());
        },

        /** The PDF or the Excel of the report on screen. */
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

        /**
         * Opens an auxiliary account's ledger with the report's period, Cierre and Sin
         * reversión, and its cost center when exactly one was chosen.
         */
        abrirAuxiliar(linea) {
            if (!linea.auxiliary || !this.objGenerado) {
                return;
            }
            const filtros = this.objGenerado;
            const params = new URLSearchParams({
                cuenta: linea.code,
                fecha: filtros.fecha,
                fecha2: filtros.fecha2,
                cierre: filtros.cierre,
                sin_reversion: filtros.sin_reversion,
            });
            const centros = filtros.centros.split(",").filter((centro) => centro !== "");
            if (centros.length === 1) {
                params.set("cc", centros[0]);
            }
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
