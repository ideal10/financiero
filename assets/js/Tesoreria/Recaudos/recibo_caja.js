/**
 * Tesorería > Recibo de caja: crear (tipo_pagina 1), ver (tipo_pagina 2) and
 * buscar (tipo_pagina 3). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/ReciboCajaController.php, which reads and saves it
 * through Modules\Tesoreria\ReciboCaja like the legacy teso-recibocaja.php,
 * teso-buscarecibocaja.php and teso-recibocajaver.php. The screens keep the
 * legacy rules on purpose: the settlement fills the concept only while it is
 * empty, a date of another year asks whether to change Vigencia (which picks
 * the property tax incomes), Buscar needs the number or a date, and the PDF
 * is still the legacy teso-pdfrecaja01.php.
 */
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlControlador = base_url + "/Tesoreria/Recaudos/ReciboCaja";
const urlCrear = base_url + "/tesoreria/recaudos/recibos-caja/crear";
const urlBuscar = base_url + "/tesoreria/recaudos/recibos-caja/buscar";
const urlVer = base_url + "/tesoreria/recaudos/recibos-caja/ver/";
const urlPdf = base_url + "/teso-pdfrecaja01.php";
const claveBusqueda = "reciboCajaBuscar";

/** Where double clicking the settlement and the lines of Ver opened, by receipt type. */
const urlLiquidaciones = {
    1: base_url + "/teso-predialver.php?idpredial=",
    2: base_url + "/teso-industriaver.php?idrecaudo=",
    3: base_url + "/tesoreria/ingresos/otros-recaudos/ver/",
};
const urlIngresos = {
    1: base_url + "/tesoreria/ingresos/predial/editar/",
    2: base_url + "/teso-editaIngresosIca.php?idr=",
    3: base_url + "/tesoreria/ingresos/otros-tributos/editar/",
};

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** The screen before a settlement is found. */
const liquidacionVacia = () => ({
    found: false,
    value: "",
    third_party: "",
    third_party_name: "",
    installment: "",
    installments: "",
    lines: [],
    total: 0,
});

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        // Coming back from Ver (?recibo=N only) restores the last search.
        const filtros = params.has("numero") ? params : new URLSearchParams(params.has("recibo") ? sessionStorage.getItem(claveBusqueda) ?? "" : "");
        const hoy = new Date();
        return {
            isLoading: false,
            strModal: "",
            tipos: { 1: "Predial", 2: "Industria y Comercio", 3: "Otros Recaudos" },

            // Crear
            intConsecutivo: "",
            strFecha: ymd(hoy),
            strVigencia: String(hoy.getFullYear()),
            /** The year last answered for, so a date of the same year does not ask again. */
            strVigenciaSistema: String(hoy.getFullYear()),
            strTipo: "",
            strLiquidacion: "",
            strModo: "",
            /** The active cash boxes, the primary one first, and the one chosen. */
            arrCajas: [],
            intCaja: null,
            objCuenta: { numero: "", nombre: "" },
            strConcepto: "",
            strNota: "",
            strNotaModal: "",
            objLiquidacion: liquidacionVacia(),
            strLetras: "",
            strBuscarModal: "",
            arrLiquidaciones: [],
            strBuscarLiquidacion: "",
            intPaginaLiquidacion: 1,
            intTotalLiquidaciones: 1,
            arrModal: [],

            // Buscar: opens on the current month, up to today.
            objBuscar: {
                numero: filtros.get("numero") ?? "",
                fecha_inicial: filtros.get("fecha_inicial") ?? ymd(new Date(hoy.getFullYear(), hoy.getMonth(), 1)),
                fecha_final: filtros.get("fecha_final") ?? ymd(hoy),
                tipo: filtros.get("tipo") ?? "",
                por_pagina: filtros.get("por_pagina") ?? "10",
            },
            intPagina: Number(filtros.get("pagina") ?? 1),
            intResaltado: Number(params.get("recibo") ?? 0),
            intInicioPagina: 1,
            intTotalBotones: 1,
            intTotalPaginas: 1,
            intTotalResultados: 0,
            arrBotones: [],
            arrData: [],
            strMensaje: "",
            estados: {
                S: { texto: "Activo", clase: "badge-success" },
                N: { texto: "Anulado", clase: "badge-danger" },
                R: { texto: "Reversado", clase: "badge-warning" },
            },

            // Ver
            objRecibo: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
            strTab: "recibo",
        };
    },
    computed: {
        /** Crear only: whether the user chose or typed something that leaving the page would lose (the date and the vigencia are defaults). */
        hayCambios() {
            return this.strTipo !== "" || this.strLiquidacion.trim() !== "" || this.strModo !== "" || this.objCuenta.numero.trim() !== "" || this.strConcepto.trim() !== "" || this.strNota.trim() !== "";
        },
    },
    mounted() {
        const pageType = Number(this.$refs.pageType.value);
        if (pageType === 1) {
            protegerSalida(() => this.hayCambios);
            this.getDatosIniciales();
        } else if (pageType === 2) {
            this.getDatos(this.$refs.intConsecutivo.value);
        } else if (pageType === 3) {
            // Searches on opening: the current month, or the last search coming back from Ver.
            this.getSearch(this.intPagina);
        }
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlControlador + "/" + metodo, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar", timer: 2500 });
        },

        async confirmar(titulo) {
            const result = await Swal.fire({
                icon: "question",
                title: titulo,
                showDenyButton: true,
                confirmButtonText: "Aceptar",
                denyButtonText: "Cancelar",
            });
            return result.isConfirmed;
        },

        /** Posts fields to a page in a new tab, as the legacy forms did. */
        enviarFormulario(url, campos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = url;
            campos.forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor ?? "";
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        // ---------- Crear ----------

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("getDatosIniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.intConsecutivo = objData.consecutivo;
            this.arrCajas = objData.cajas;
        },

        /**
         * A date of another year asks, once per year, whether to work with
         * that year as Vigencia, which picks the incomes of the lines.
         */
        async cambiarFecha() {
            const anio = this.strFecha.slice(0, 4);
            if (anio === "" || anio === this.strVigenciaSistema) {
                return;
            }
            this.strVigenciaSistema = anio;
            if (await this.confirmar("La fecha asignada tiene una vigencia diferente a la del sistema, desea trabajar con esta vigencia?")) {
                this.strVigencia = anio;
            }
            this.getLiquidacion();
        },

        /** The bank account only stays while Banco is chosen; Caja proposes the primary box. */
        cambiarModo() {
            if (this.strModo !== "banco") {
                this.objCuenta = { numero: "", nombre: "" };
            }
            if (this.strModo !== "caja") {
                this.intCaja = null;
            } else if (this.intCaja === null) {
                this.intCaja = this.arrCajas.find((caja) => caja.is_primary)?.id ?? null;
            }
        },

        /** Reads the settlement typed for the type chosen; the concept is filled only while empty. */
        async getLiquidacion() {
            if (this.strTipo === "" || this.strLiquidacion.trim() === "") {
                this.objLiquidacion = liquidacionVacia();
                this.strLetras = "";
                return;
            }
            this.isLoading = true;
            const objData = await this.post("getLiquidacion", {
                tipo: this.strTipo,
                liquidacion: this.strLiquidacion,
                vigencia: this.strVigencia,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.objLiquidacion = liquidacionVacia();
                this.strLetras = "";
                this.alerta(objData.msg);
                return;
            }
            const datos = objData.data;
            if (!datos.found) {
                this.objLiquidacion = liquidacionVacia();
                this.strLetras = "";
                return;
            }
            if (this.strConcepto === "") {
                this.strConcepto = datos.concept;
            }
            this.objLiquidacion = datos;
            this.strLetras = datos.in_words;
        },

        abrirCuentas() {
            this.strModal = "cuentas";
            this.strBuscarModal = "";
            this.arrModal = [];
            this.buscarCuentas();
        },

        async buscarCuentas() {
            this.isLoading = true;
            const objData = await this.post("getCuentasBancarias", { buscar: this.strBuscarModal });
            this.isLoading = false;
            this.arrModal = objData.status ? objData.data : [];
        },

        /** Lists the settlements of the chosen type that a receipt can still collect. */
        abrirLiquidaciones() {
            if (this.strTipo === "") {
                this.alerta("Seleccione el tipo de recaudo.");
                return;
            }
            this.strModal = "liquidaciones";
            this.strBuscarLiquidacion = "";
            this.buscarLiquidaciones(1);
        },

        async buscarLiquidaciones(pagina) {
            this.isLoading = true;
            const objData = await this.post("getLiquidaciones", { tipo: this.strTipo, buscar: this.strBuscarLiquidacion, pagina });
            this.isLoading = false;
            if (!objData.status) {
                this.arrLiquidaciones = [];
                this.alerta(objData.msg);
                return;
            }
            this.arrLiquidaciones = objData.data;
            this.intPaginaLiquidacion = objData.page;
            this.intTotalLiquidaciones = objData.total_pages;
        },

        elegirLiquidacion(liquidacion) {
            this.strLiquidacion = liquidacion.number;
            this.strModal = "";
            this.getLiquidacion();
        },

        elegirCuenta(cuenta) {
            this.objCuenta = { numero: cuenta.number, nombre: cuenta.account_name };
            this.strModal = "";
        },

        abrirNota() {
            this.strNotaModal = this.strNota;
            this.strModal = "nota";
        },

        async save() {
            if (this.strFecha === "" || this.strModo === "" || this.strTipo === "" || (this.strModo === "banco" && this.objCuenta.numero.trim() === "") || (this.strModo === "caja" && this.intCaja === null)) {
                this.alerta("Faltan datos para completar el registro");
                return;
            }
            if (!(await this.confirmar("Esta Seguro de Guardar"))) {
                return;
            }

            this.isLoading = true;
            const objData = await this.post("guardar", {
                tipo: this.strTipo,
                liquidacion: this.strLiquidacion,
                fecha: this.strFecha,
                vigencia: this.strVigencia,
                numero: this.intConsecutivo,
                modo: this.strModo,
                cuenta: this.objCuenta.numero,
                cash_box: this.intCaja ?? "",
                concepto: this.strConcepto,
                nota: this.strNota,
            });
            this.isLoading = false;
            if (!objData.status) {
                if (objData.consecutivo) {
                    this.intConsecutivo = objData.consecutivo;
                }
                this.alerta(objData.msg);
                return;
            }
            // As on the legacy screen, a saved receipt opens in Ver.
            await Swal.fire({ icon: "success", title: objData.msg, text: "Recibo No. " + objData.consecutivo, confirmButtonText: "Continuar", timer: 3000 });
            permitirSalida();
            window.location.href = urlVer + objData.consecutivo;
        },

        // ---------- Buscar ----------

        async getSearch(intPagina = 1) {
            this.intPagina = intPagina;
            this.isLoading = true;
            const objData = await this.post("getBuscar", { ...this.objBuscar, pagina: this.intPagina });
            this.isLoading = false;
            this.rememberSearch();
            if (!objData.status) {
                this.arrData = [];
                this.intTotalResultados = 0;
                this.strMensaje = objData.msg;
                return;
            }
            this.arrData = objData.data;
            this.intPagina = objData.page;
            this.intInicioPagina = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
            this.strMensaje = this.arrData.length ? "" : "No hay resultados de su busqueda.";
        },

        /** Keeps the filters in the address, so coming back from Ver restores them. */
        rememberSearch() {
            const params = new URLSearchParams({ ...this.objBuscar, pagina: this.intPagina });
            sessionStorage.setItem(claveBusqueda, params.toString());
            if (this.intResaltado) {
                params.set("recibo", this.intResaltado);
            }
            window.history.replaceState(null, "", urlBuscar + "?" + params.toString());
        },

        verRecibo(recibo) {
            window.location.href = urlVer + recibo;
        },

        /** Every receipt of the search, not only this page, in the Excel of Modules\Tesoreria\ReciboCaja\ReciboCajaSpreadsheet. */
        excel() {
            this.enviarFormulario(urlControlador + "/excel", Object.entries(this.objBuscar));
        },

        /** The rows of this page, with the columns of the legacy reporterecibos.csv. */
        csv() {
            const filas = [["RECIBO", "CONCEPTO", "FECHA", "Doc Tercero", "TERCERO", "VALOR", "NO LIQUIDACION", "TIPO", "ESTADO"]];
            this.arrData.forEach((data) => {
                filas.push([data.number, data.concept, data.date, data.third_party, data.third_party_name, data.value, data.settlement, data.type_label, data.status]);
            });
            const contenido = filas.map((fila) => fila.join(";")).join("\r\n") + "\r\n";
            const enlace = document.createElement("a");
            enlace.href = URL.createObjectURL(new Blob(["﻿" + contenido], { type: "text/csv;charset=utf-8" }));
            enlace.download = "reporterecibos.csv";
            document.body.appendChild(enlace);
            enlace.click();
            document.body.removeChild(enlace);
            URL.revokeObjectURL(enlace.href);
        },

        // ---------- Ver ----------

        async getDatos(recibo) {
            this.isLoading = true;
            const objData = await this.post("getDatos", { recibo });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objRecibo = objData.recibo;
            this.strLetras = objData.letras;
            this.objVecinos = objData.vecinos;
            this.strNumero = objData.recibo.number;
        },

        /** Opens another receipt: the arrows go to the closest one before or after, Enter to the number typed. */
        irA(recibo) {
            const numero = String(recibo ?? "").trim();
            if (numero === "" || numero === String(this.objRecibo.number)) {
                this.strNumero = this.objRecibo.number;
                return;
            }
            window.location.href = urlVer + encodeURIComponent(numero);
        },

        verLiquidacion() {
            const url = urlLiquidaciones[this.objRecibo.type];
            if (url) {
                window.open(url + encodeURIComponent(this.objRecibo.settlement));
            }
        },

        verIngreso(codigo) {
            const url = urlIngresos[this.objRecibo.type];
            if (url) {
                window.open(url + encodeURIComponent(codigo));
            }
        },

        abrirNotaRecibo() {
            this.strNotaModal = this.objRecibo.note;
            this.strModal = "nota";
        },

        async guardarNota() {
            this.isLoading = true;
            const objData = await this.post("guardarNota", {
                recibo: this.objRecibo.number,
                nota: this.strNotaModal,
                valor: this.objRecibo.value,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objRecibo.note = this.strNotaModal;
            this.strModal = "";
        },

        /** The fields teso-pdfrecaja01.php reads, as the legacy Ver form posted them. */
        pdf() {
            const recibo = this.objRecibo;
            const campos = [
                ["idcomp", recibo.number],
                ["fecha", recibo.date],
                ["estado", recibo.status],
                ["tipo", recibo.type === "1" ? (recibo.is_agreement ? "1" : "2") : ""],
                ["idrecaudo", recibo.settlement],
                ["modorec", recibo.mode],
                ["cb", recibo.bank_account_number],
                ["nbanco", recibo.bank_name],
                ["concepto", recibo.concept],
                ["tercero", recibo.third_party],
                ["ntercero", recibo.third_party_name],
                ["totalcf", recibo.total != 0 ? formatNumber(recibo.total) : "0"],
                ["letras", this.strLetras],
                ["usuario_elaboro", recibo.created_by],
            ];
            recibo.lines.forEach((linea) => {
                campos.push(["dcoding[]", linea.code], ["dncoding[]", linea.name], ["dvalores[]", linea.value]);
            });
            this.enviarFormulario(urlPdf, campos);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
