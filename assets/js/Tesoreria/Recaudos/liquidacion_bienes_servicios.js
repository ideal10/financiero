/**
 * Tesorería > Liquidación bienes y servicios: crear (tipo_pagina 1), ver
 * (tipo_pagina 2) and buscar (tipo_pagina 3). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/LiquidacionBienesServiciosController.php, which
 * reads and saves it through Modules\Tesoreria\BienesServicios like the legacy
 * teso-liquidabienesservicios*.php pages. The screen keeps the legacy rules
 * on purpose (see docs/es/tesoreria/liquidacion-bienes-servicios.md).
 */
import { EstadoFormulario, huella, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlControlador = base_url + "/Tesoreria/Recaudos/LiquidacionBienesServicios";
const urlBuscar = base_url + "/tesoreria/liquidaciones/bienes-servicios/buscar";
const urlVer = base_url + "/tesoreria/liquidaciones/bienes-servicios/ver/";
const claveBusqueda = "liquidacionBienesServiciosBuscar";

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** What the user fills in on Crear; the date, the vigencia and the causation are defaults and are left out. */
const contenido = (vue) => ({
    tercero: vue.objTercero.documento,
    concepto: vue.strConcepto,
    centroCosto: vue.strCentroCosto,
    ingreso: vue.objIngreso.codigo,
    lineas: vue.arrLineas,
    retenciones: vue.arrRetenciones,
});

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        const filtros = params.has("fecha_inicial") ? params : new URLSearchParams(sessionStorage.getItem(claveBusqueda) ?? "");
        const hoy = new Date();
        return {
            isLoading: false,
            strTab: "orden",

            // Crear
            intConsecutivo: "",
            strFecha: ymd(hoy),
            strVigencia: String(hoy.getFullYear()),
            strCausacion: "1",
            strCentroCosto: "",
            strConcepto: "",
            objTercero: { documento: "", nombre: "" },
            // codigo and nombre come from the income looked up; iva and concepto only from the picker.
            objIngreso: { codigo: "", nombre: "", iva: "", concepto: "" },
            // Whether the last income looked up is taxed: the legacy screen booked the VAT of every line by it.
            strGravado: "",
            objFuente: { codigo: "", nombre: "" },
            strValor: "0",
            arrLineas: [],
            strLetras: "",
            arrCentros: [],

            // Retenciones (crear and ver)
            arrRetencionesDisponibles: [],
            arrRetenciones: [],
            objRetencion: { id: "", porcentaje: "", valor: "" },

            // Pickers
            strModal: "",
            strBuscarModal: "",
            arrModal: [],
            objModales: {
                terceros: { titulo: "Terceros", placeholder: "Documento o nombre" },
                ingresos: { titulo: "Bienes y servicios", placeholder: "Código o nombre" },
                fuentes: { titulo: "Fuentes", placeholder: "Código o nombre" },
            },

            // Buscar
            objBuscar: {
                numero: filtros.get("numero") ?? "",
                concepto: filtros.get("concepto") ?? "",
                fecha_inicial: filtros.get("fecha_inicial") ?? ymd(new Date(hoy.getFullYear(), 0, 1)),
                fecha_final: filtros.get("fecha_final") ?? ymd(hoy),
            },
            isBuscado: false,
            objRecaudo: null,
            intResaltado: Number(params.get("liquidacion") ?? 0),
            arrData: [],

            // Ver
            objLiquidacion: null,
            objVecinas: { previous: null, next: null },
            strNumero: "",
            strError: "",

            /** Crear: the content as loaded or as last saved (the form stays on screen after saving). */
            strGuardado: "",
        };
    },
    computed: {
        /** Crear only: what was filled in differs from the empty form or from the last save. */
        hayCambios() {
            return this.strGuardado !== "" && huella(contenido(this)) !== this.strGuardado;
        },
        totalNeto() {
            return this.arrLineas.reduce((total, linea) => total + Number(linea.net_value), 0);
        },
        totalIva() {
            return this.arrLineas.reduce((total, linea) => total + Number(linea.vat_value), 0);
        },
        totalLineas() {
            return this.arrLineas.reduce((total, linea) => total + Number(linea.total_value), 0);
        },
        totalRetenciones() {
            return this.arrRetenciones.reduce((total, retencion) => total + Number(retencion.value), 0);
        },
    },
    watch: {
        totalLineas() {
            this.actualizarLetras();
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
            // The legacy screen searched only when asked; a search kept in the address, or Atrás from a settlement, runs again.
            const params = new URLSearchParams(window.location.search);
            if (params.has("fecha_inicial") || params.has("liquidacion")) {
                this.getBuscar();
            }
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

        soloDecimal(valor) {
            const limpio = String(valor ?? "").replace(/[^0-9.]/g, "");
            const [entero, ...decimales] = limpio.split(".");
            return decimales.length ? entero + "." + decimales.join("") : entero;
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
            this.arrCentros = objData.centros;
            this.arrRetencionesDisponibles = objData.retenciones;
            this.arrRetenciones = objData.retenciones_iniciales;
            this.strGuardado = huella(contenido(this));
            this.actualizarLetras();
        },

        cambiarVigencia() {
            this.strVigencia = this.strFecha.split("-")[0] ?? "";
        },

        async actualizarLetras() {
            const objData = await this.post("getLetras", { total: this.totalLineas });
            if (objData.status) {
                this.strLetras = objData.letras;
            }
        },

        async buscarTercero() {
            if (this.objTercero.documento === "") {
                return;
            }
            const objData = await this.post("getTercero", { documento: this.objTercero.documento });
            // As on the legacy screen, an unknown document stays typed, without a name.
            this.objTercero.nombre = objData.status ? objData.nombre : "";
            if (!objData.status) {
                this.alerta(objData.msg);
            }
        },

        async buscarIngreso() {
            if (this.objIngreso.codigo === "") {
                return;
            }
            const objData = await this.post("getIngreso", { codigo: this.objIngreso.codigo });
            if (!objData.status) {
                this.objIngreso.codigo = "";
                this.objIngreso.nombre = "";
                this.strGravado = "";
                this.alerta(objData.msg);
                return;
            }
            this.objIngreso.nombre = objData.data.name;
            this.strGravado = objData.data.taxed;
            this.strCausacion = objData.data.taxed === "N" ? "2" : "1";
        },

        abrirFuentes() {
            if (this.objIngreso.codigo === "") {
                this.alerta("Seleccione primero el código de ingreso");
                return;
            }
            this.abrirModal("fuentes");
        },

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.buscarModal();
        },

        async buscarModal() {
            const metodos = { terceros: "getTerceros", ingresos: "getIngresos", fuentes: "getFuentes" };
            this.isLoading = true;
            const objData = await this.post(metodos[this.strModal], { buscar: this.strBuscarModal, ingreso: this.objIngreso.codigo });
            this.isLoading = false;
            this.arrModal = objData.status ? objData.data : [];
        },

        async elegirModal(item) {
            if (this.strModal === "terceros") {
                this.objTercero = { documento: item.document, nombre: item.name };
            } else if (this.strModal === "fuentes") {
                this.objFuente = { codigo: item.code, nombre: item.name };
            } else {
                if (!item.parametrized) {
                    this.alerta("Parametriza correctamente el código de ingreso");
                    return;
                }
                this.objIngreso = { codigo: item.code, nombre: item.name, iva: item.vat_code, concepto: item.accounting_concept };
                this.strModal = "";
                await this.buscarIngreso();
                return;
            }
            this.strModal = "";
        },

        async agregarLinea() {
            if (this.objIngreso.codigo === "" || !(parseFloat(this.strValor) > 0) || this.strCentroCosto === "") {
                this.alerta("Falta informacion para poder Agregar");
                return;
            }
            this.isLoading = true;
            const objData = await this.post("calcularLinea", {
                codigo: this.objIngreso.codigo,
                nombre: this.objIngreso.nombre,
                cc: this.strCentroCosto,
                fuente: this.objFuente.codigo,
                valor: this.strValor,
                conciva: this.objIngreso.iva,
                vconcepto: this.objIngreso.concepto,
                causacion: this.strCausacion,
                gravado: this.strGravado,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrLineas.push(objData.data);
            // What the legacy screen cleared after adding: the source's name and the causation stay.
            this.objIngreso = { codigo: "", nombre: "", iva: "", concepto: "" };
            this.objFuente.codigo = "";
            this.strValor = "0";
            this.strCentroCosto = "";
        },

        async eliminarLinea(index) {
            if (await this.confirmarEliminar()) {
                this.arrLineas.splice(index, 1);
            }
        },

        elegirRetencion() {
            const retencion = this.arrRetencionesDisponibles.find((item) => item.id === this.objRetencion.id);
            // The legacy screen proposed the percentage only when the field was empty.
            if (retencion && this.objRetencion.porcentaje === "") {
                this.objRetencion.porcentaje = retencion.percentage;
            }
        },

        agregarRetencion() {
            if (this.objRetencion.id === "" || this.objRetencion.valor === "") {
                this.alerta("Falta informacion para poder Agregar");
                return;
            }
            const retencion = this.arrRetencionesDisponibles.find((item) => item.id === this.objRetencion.id);
            this.arrRetenciones.push({
                id: retencion.id,
                name: retencion.code + " - " + retencion.name,
                percentage: this.objRetencion.porcentaje,
                value: this.objRetencion.valor,
            });
            this.objRetencion = { id: "", porcentaje: "", valor: "0" };
        },

        async eliminarRetencion(index) {
            if (await this.confirmarEliminar()) {
                this.arrRetenciones.splice(index, 1);
            }
        },

        async confirmarEliminar() {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Esta Seguro de Eliminar?",
                showDenyButton: true,
                confirmButtonText: "Eliminar",
                denyButtonText: "Cancelar",
            });
            return result.isConfirmed;
        },

        async save() {
            if (this.strFecha === "" || this.arrLineas.length === 0) {
                this.alerta("Faltan datos para completar el registro");
                return;
            }
            const result = await Swal.fire({
                icon: "question",
                title: "¿Esta seguro guardar?",
                showDenyButton: true,
                confirmButtonText: "Guardar",
                denyButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }

            this.isLoading = true;
            const objData = await this.post("guardar", {
                fecha: this.strFecha,
                vigencia: this.strVigencia,
                causacion: this.strCausacion,
                cc: this.strCentroCosto,
                concepto: this.strConcepto,
                tercero: this.objTercero.documento,
                gravado: this.strGravado,
                lineas: JSON.stringify(this.arrLineas),
                retenciones: JSON.stringify(this.arrRetenciones),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            // As on the legacy screen, the form stays as it is after saving, so nothing is left to lose.
            this.strGuardado = huella(contenido(this));
            Swal.fire({ icon: "success", title: objData.msg, text: "Liquidación No. " + objData.consecutivo, confirmButtonText: "Continuar", timer: 3000 });
        },

        // ---------- Buscar ----------

        async getBuscar() {
            if (this.objBuscar.fecha_inicial === "" || this.objBuscar.fecha_final === "") {
                this.alerta("Falta digitar fecha");
                return;
            }
            this.isLoading = true;
            const objData = await this.post("getBuscar", this.objBuscar);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.isBuscado = true;
            this.arrData = objData.data;
            const params = new URLSearchParams(this.objBuscar);
            sessionStorage.setItem(claveBusqueda, params.toString());
            if (this.intResaltado) {
                params.set("liquidacion", this.intResaltado);
            }
            window.history.replaceState(null, "", urlBuscar + "?" + params.toString());
        },

        /**
         * Downloads the Excel of the settlements the filters find, the same
         * ones Buscar lists.
         */
        excel() {
            if (this.objBuscar.fecha_inicial === "" || this.objBuscar.fecha_final === "") {
                this.alerta("Falta digitar fecha");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/excel";
            Object.entries(this.objBuscar).forEach(([clave, valor]) => {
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

        verLiquidacion(liquidacion) {
            window.location.href = urlVer + liquidacion;
        },

        // ---------- Ver ----------

        async getDatos(liquidacion) {
            this.isLoading = true;
            const objData = await this.post("getDatos", { liquidacion });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objLiquidacion = objData.liquidacion;
            this.strLetras = objData.letras;
            this.arrRetencionesDisponibles = objData.retenciones;
            this.arrRetenciones = objData.liquidacion.withholdings;
            this.objRecaudo = objData.recaudo;
            this.objVecinas = objData.vecinas;
            this.strNumero = objData.liquidacion.number;
        },

        /** Opens another settlement: the arrows go to the one before or after, Enter to the number typed. */
        irA(liquidacion) {
            const numero = String(liquidacion ?? "").trim();
            if (numero === "" || numero === String(this.objLiquidacion.number)) {
                this.strNumero = this.objLiquidacion.number;
                return;
            }
            window.location.href = urlVer + encodeURIComponent(numero);
        },

        /** Annuls the settlement on the screen; the page reloads so the toolbar and the status follow. */
        async anular() {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Esta Seguro de Anular?",
                showDenyButton: true,
                confirmButtonText: "Anular",
                denyButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            const objData = await this.post("anular", { liquidacion: this.objLiquidacion.number });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg });
            window.location.reload();
        },

        /** The PDF prints the withholdings on the screen, as the legacy one did. */
        pdf() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/pdf";
            Object.entries({ liquidacion: this.objLiquidacion.number, retenciones: JSON.stringify(this.arrRetenciones) }).forEach(([clave, valor]) => {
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
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
