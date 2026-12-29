/**
 * Informes Contraloría > Anexo 6. Data:
 * app/Http/Controllers/Informes/Contabilidad/Anexo6ContraloriaController.php
 * (see docs/es/contabilidad/informes-contraloria.md). A double click on an
 * account opens its ledger with the report's period, as the legacy page did.
 */
import { reporteContraloria } from "./contraloria_comun.js";

const urlAuxiliar = base_url + "/contabilidad/reportes/auxiliar-cuenta";

Vue.createApp({
    mixins: [reporteContraloria("anexo-6")],
    avisos: {
        inicial: "Escoja la vigencia y el periodo. Sin cuentas, salen todas.",
        generado: "Doble clic en una cuenta para abrir su auxiliar con el mismo periodo.",
        exportaciones: ", el PDF y el Excel",
    },
    data() {
        return {
            arrVigencias: [],
            arrPeriodos: [],
            objFiltros: { vigencia: "", periodo: "", cuenta1: "", cuenta2: "" },
            objPeriodo: null,
            arrFilas: [],
            objTotales: {},

            isModalCuentas: false,
            strCampoCuenta: "",
            strBuscarCuenta: "",
            arrCuentas: [],
            intEsperaCuentas: null,
            intBusquedaCuentas: 0,
        };
    },
    async mounted() {
        const objData = await this.post("opciones");
        if (!objData.status) {
            this.alerta(objData.msg);
            return;
        }
        this.arrVigencias = objData.vigencias;
        this.arrPeriodos = objData.periodos;
    },
    methods: {
        filtros() {
            return { ...this.objFiltros };
        },

        async generar() {
            if (this.objFiltros.vigencia === "" || this.objFiltros.periodo === "") {
                this.alerta("Escoja la vigencia y el periodo.", "warning");
                return;
            }
            const objData = await this.pedirReporte();
            if (!objData) {
                return;
            }
            this.arrFilas = objData.filas;
            this.objTotales = objData.totales;
            this.objPeriodo = { fecha: objData.desde, fecha2: objData.hasta };
        },

        exportarPdf() {
            this.enviar("pdf");
        },

        exportarExcel() {
            this.enviar("excel");
        },

        abrirAuxiliar(fila) {
            const params = new URLSearchParams({ cuenta: fila.codigo, ...this.objPeriodo, cierre: "0", sin_reversion: "0" });
            window.open(urlAuxiliar + "?" + params.toString());
        },

        soloNumeros(valor) {
            return String(valor ?? "").replace(/\D/g, "");
        },

        abrirCuentas(campo) {
            this.strCampoCuenta = campo;
            this.isModalCuentas = true;
            this.buscarCuentas();
        },

        /** Searches as the user types, once they pause for a moment. */
        buscarCuentasAlEscribir() {
            clearTimeout(this.intEsperaCuentas);
            this.intEsperaCuentas = setTimeout(() => this.buscarCuentas(), 300);
        },

        /** An answer to an older search is dropped. */
        async buscarCuentas() {
            clearTimeout(this.intEsperaCuentas);
            const intBusqueda = ++this.intBusquedaCuentas;
            const objData = await this.post("cuentas", { buscar: this.strBuscarCuenta });
            if (intBusqueda === this.intBusquedaCuentas) {
                this.arrCuentas = objData.status ? objData.data : [];
            }
        },

        elegirCuenta(cuenta) {
            this.objFiltros[this.strCampoCuenta] = cuenta.code;
            this.isModalCuentas = false;
        },
    },
}).mount("#myapp");
