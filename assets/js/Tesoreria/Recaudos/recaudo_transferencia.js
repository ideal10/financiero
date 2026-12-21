/**
 * Tesorería > Recaudo > Recaudo de transferencia: crear (tipo_pagina 1), ver
 * (2) and buscar (3), and the same Ver and Buscar under Contabilidad >
 * Herramientas > Reflejar (modo "reflejar", where Ver only reflects). The data
 * comes from app/Http/Controllers/Tesoreria/Recaudos/RecaudoTransferenciaController.php
 * and app/Http/Controllers/Contabilidad/Herramientas/Reflejar/ReflejarRecaudoTransferenciaController.php,
 * which read and save it through Modules\Tesoreria\RecaudoTransferencia as the
 * legacy RecaudosController did (see docs/es/tesoreria/recaudo-transferencia.md).
 */
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const urlRecaudos = base_url + "/tesoreria/recaudos/transferencia/";
const urlReflejar = base_url + "/contabilidad/herramientas/comprobante-transferencia/";

/** Y-m-d of a local date. */
const fechaLocal = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
const hoy = new Date();

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** What Ver can change and save: the date and where the money was collected. */
const editables = (strFecha, objCuenta) => ({ fecha: strFecha, cuenta: objCuenta?.key ?? "" });

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,
            /** "" under Tesorería, "reflejar" under Contabilidad > Reflejar. */
            strModo: "",
            isEditable: false,
            strTab: "detalle",

            // Crear and Ver
            strFecha: "",
            objLiquidacion: null,
            objCuenta: null,
            strGuardado: "",
            strModal: "",
            strBuscarModal: "",
            arrModal: [],
            intPaginaModal: 1,
            intPaginasModal: 1,
            objModales: {
                liquidaciones: { titulo: "Liquidaciones pendientes", placeholder: "Código, documento o concepto", metodo: "liquidaciones" },
                bancos: { titulo: "Cuentas bancarias", placeholder: "Banco, cuenta contable o número de cuenta", metodo: "cuentas-bancarias" },
                medios: { titulo: "Medios de pago", placeholder: "Nombre, cuenta contable o tercero", metodo: "medios-pago" },
            },

            // Buscar
            isFiltrosOcultos: false,
            objBuscar: { fecha_inicial: `${hoy.getFullYear()}-01-01`, fecha_final: fechaLocal(hoy), codigo: "", liquidacion: "", documento: "", buscar: "" },
            /** The filters of the last search, which the Excel repeats on the server. */
            objBuscado: null,
            strPorPagina: "25",
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver
            objRecaudo: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        isReflejar() {
            return this.strModo === "reflejar";
        },
        urlBase() {
            return this.isReflejar ? urlReflejar : urlRecaudos;
        },
        /**
         * Crear: a liquidation or an account was chosen. Ver: the date or the
         * account differ from what is saved (only while it can be saved).
         */
        hayCambios() {
            if (this.intTipoPagina === 1) {
                return this.objLiquidacion !== null || this.objCuenta !== null;
            }
            if (this.intTipoPagina === 2) {
                return this.isEditable && this.strGuardado !== "" && huella(editables(this.strFecha, this.objCuenta)) !== this.strGuardado;
            }
            return false;
        },
        botonesPagina() {
            const inicio = Math.max(1, Math.min(this.intPagina - 2, this.intPaginas - 4));
            const fin = Math.min(this.intPaginas, inicio + 4);
            const botones = [];
            for (let pagina = inicio; pagina <= fin; pagina++) {
                botones.push(pagina);
            }
            return botones;
        },
    },
    mounted() {
        const pageType = Number(this.$refs.pageType.value);
        this.intTipoPagina = pageType;
        this.strModo = this.$refs.modo?.value ?? "";
        if (pageType === 1) {
            protegerSalida(() => this.hayCambios);
            this.strFecha = fechaLocal(new Date());
        } else if (pageType === 2) {
            this.isEditable = Boolean(this.$refs.editable?.value);
            protegerSalida(() => this.hayCambios);
            this.getDatos(this.$refs.intConsecutivo.value);
        } else if (pageType === 3) {
            this.getBusqueda(1);
        }
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(this.urlBase + metodo, { method: "POST", body: formData });
                const objData = await response.json();
                if (!response.ok && objData.status === undefined) {
                    return { status: false, msg: objData.message ?? "Datos no válidos." };
                }
                return objData;
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });
        },

        async confirmar(titulo, texto = "") {
            const result = await Swal.fire({
                icon: "question",
                title: titulo,
                text: texto,
                showCancelButton: true,
                confirmButtonText: "Sí",
                cancelButtonText: "No, cancelar",
            });
            return result.isConfirmed;
        },

        /** Y-m-d → d/m/Y. */
        fechaCorta(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : fecha;
        },

        enviarFormulario(url, datos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = url;
            Object.entries(datos).forEach(([clave, valor]) => {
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

        // ---------- Pickers (Crear and Ver) ----------

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.buscarModal(1);
        },

        /** The bank accounts for a settlement with financing, the payment media for one without. */
        abrirCuentas() {
            const liquidacion = this.intTipoPagina === 1 ? this.objLiquidacion : this.objRecaudo?.settlement;
            if (!liquidacion) {
                this.alerta("Elija primero la liquidación.");
                return;
            }
            this.abrirModal(liquidacion.with_funds ? "bancos" : "medios");
        },

        async buscarModal(pagina = 1) {
            const modal = this.objModales[this.strModal];
            if (!modal) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(modal.metodo, { buscar: this.strBuscarModal, pagina });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrModal = objData.data;
            this.intPaginaModal = pagina;
            this.intPaginasModal = objData.paginas ?? 1;
        },

        /** A new settlement may be collected in another kind of account, so the account is chosen again. */
        elegirLiquidacion(liquidacion) {
            this.objLiquidacion = liquidacion;
            this.objCuenta = null;
            this.strModal = "";
        },

        elegirCuenta(cuenta) {
            this.objCuenta = cuenta;
            this.strModal = "";
        },

        // ---------- Crear ----------

        async save() {
            if (this.isLoading) {
                return;
            }
            if (this.intTipoPagina === 2) {
                await this.actualizar();
                return;
            }
            if (this.strFecha === "" || !this.objLiquidacion || !this.objCuenta) {
                this.alerta("Faltan datos para completar el registro.");
                return;
            }
            if (!(await this.confirmar("¿Esta Seguro de Guardar?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", { fecha: this.strFecha, liquidacion: this.objLiquidacion.number, cuenta: this.objCuenta.key });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = this.urlBase + "ver/" + objData.consecutivo;
        },

        // ---------- Buscar ----------

        async getBusqueda(pagina) {
            if (this.isLoading) {
                return;
            }
            if ((this.objBuscar.fecha_inicial === "") !== (this.objBuscar.fecha_final === "")) {
                this.alerta("Seleccione las dos fechas o ninguna.");
                return;
            }
            if (this.objBuscar.fecha_inicial !== "" && this.objBuscar.fecha_inicial > this.objBuscar.fecha_final) {
                this.alerta("La fecha inicial no puede ser mayor a la fecha final.");
                return;
            }
            this.isLoading = true;
            const objData = await this.post("busqueda", { ...this.objBuscar, pagina, por_pagina: this.strPorPagina });
            this.isLoading = false;
            this.isBuscado = true;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objBuscado = { ...this.objBuscar };
            this.arrData = objData.data;
            this.intTotal = objData.total;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },

        ver(numero) {
            window.location.href = this.urlBase + "ver/" + numero;
        },

        /** Every collection of the last search, not only this page, as an Excel file. */
        excel() {
            if (!this.objBuscado) {
                this.alerta("Realice una búsqueda primero.", "warning");
                return;
            }
            this.enviarFormulario(this.urlBase + "excel", this.objBuscado);
        },

        // ---------- Ver ----------

        async getDatos(numero) {
            this.isLoading = true;
            const objData = await this.post("datos", { recaudo: numero });
            this.isLoading = false;
            this.objVecinos = objData.vecinos ?? { previous: null, next: null };
            if (!objData.status) {
                this.objRecaudo = null;
                this.strError = objData.msg;
                return;
            }
            this.objRecaudo = objData.recaudo;
            this.strNumero = String(objData.recaudo.number);
            this.strFecha = objData.recaudo.date;
            this.objCuenta = objData.recaudo.collected_in;
            this.strGuardado = huella(editables(this.strFecha, this.objCuenta));
        },

        /** The toolbar's Guardar of an active collection: its date and its account. */
        async actualizar() {
            if (!this.objRecaudo || this.strFecha === "" || !this.objCuenta) {
                this.alerta("Faltan datos para completar el registro.");
                return;
            }
            if (!(await this.confirmar("¿Esta Seguro de Guardar?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("actualizar", { recaudo: this.objRecaudo.number, fecha: this.strFecha, cuenta: this.objCuenta.key });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            await this.getDatos(this.objRecaudo.number);
        },

        /**
         * The toolbar's Anular, which the controller shows only for an active
         * collection the user may still change.
         */
        async anular() {
            if (!this.objRecaudo) {
                return;
            }
            const numero = this.objRecaudo.number;
            // Annulling reloads the page, so the edits not saved would be lost.
            if (!(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            if (!(await this.confirmar(`¿Esta Seguro de Anular el Recaudo de transferencia ${numero}?`))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { recaudo: numero });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.reload();
        },

        /**
         * Reflejar: writes the collection's voucher again. From the list the
         * number comes with the row; from Ver it is the one shown.
         */
        async reflejar(numero = null) {
            const recaudo = numero ?? this.objRecaudo?.number;
            if (!recaudo || this.isLoading) {
                return;
            }
            if (!(await this.confirmar("¿Estás segur@ de reflejar?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("reflejar", { recaudo });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar" });
        },

        async irA(numero) {
            if (numero === null || String(numero).trim() === "") {
                return;
            }
            if (!(await confirmarDescartar(this.hayCambios))) {
                this.strNumero = String(this.objRecaudo?.number ?? "");
                return;
            }
            permitirSalida();
            // A full load, so the toolbar matches the collection shown.
            window.location.href = this.urlBase + "ver/" + numero;
        },

        /** The liquidation, in the screen that shows it: Tesorería's, or Contabilidad's under Reflejar. */
        verLiquidacion() {
            const numero = this.objRecaudo.settlement.number;
            window.open(base_url + (this.isReflejar ? "/contabilidad/herramientas/reconocimiento-transferencia/ver/" : "/tesoreria/liquidaciones/transferencia/ver/") + numero, "_blank");
        },

        pdf() {
            if (this.objRecaudo) {
                window.open(this.urlBase + "pdf/" + this.objRecaudo.number, "_blank");
            }
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
