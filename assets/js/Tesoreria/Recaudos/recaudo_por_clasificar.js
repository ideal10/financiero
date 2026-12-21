/**
 * Tesorería > Recaudo por clasificar: crear (tipo_pagina 1), ver
 * (tipo_pagina 2) and buscar (tipo_pagina 3). The data comes from
 * app/Http/Controllers/Tesoreria/Recaudos/RecaudoPorClasificarController.php, which reads and
 * saves it through Modules\Tesoreria\RecaudoPorClasificar like the legacy
 * teso-sinidentificar.php pages. The screen keeps the legacy rules on
 * purpose (see docs/es/tesoreria/recaudo-por-clasificar.md): the income of every line
 * is the one set up for unclassified collections, the date may not be before
 * the user's lock date, and the manual identification is saved as typed.
 */
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlControlador = base_url + "/Tesoreria/Recaudos/RecaudoPorClasificar";
const urlCrear = base_url + "/tesoreria/recaudos/por-clasificar/crear";
const urlBuscar = base_url + "/tesoreria/recaudos/por-clasificar/buscar";
const urlVer = base_url + "/tesoreria/recaudos/por-clasificar/ver/";
const urlIdentificado = base_url + "/tesoreria/recaudos/identificar/ver/";
const claveBusqueda = "recaudoPorClasificarBuscar";

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** What each status of a collection is called and painted. */
const estados = {
    S: { texto: "Activo", clase: "badge-success" },
    P: { texto: "Activo", clase: "badge-success" },
    I: { texto: "Identificado", clase: "badge-primary" },
    N: { texto: "Anulado", clase: "badge-danger" },
    R: { texto: "Reversado", clase: "badge-warning" },
};

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        const filtros = params.has("fecha_inicial") ? params : new URLSearchParams(params.has("recibo") ? sessionStorage.getItem(claveBusqueda) ?? "" : "");
        const hoy = new Date();
        return {
            isLoading: false,
            urlIdentificado,

            // Crear
            intConsecutivo: "",
            strFecha: ymd(hoy),
            strFechaBloqueo: "",
            strVigencia: "",
            objCuenta: { numero: "", nombre: "", cuenta_contable: "", tercero: "" },
            strConcepto: "",
            objTercero: { documento: "", nombre: "" },
            objIngreso: { code: "", name: "" },
            arrCentros: [],
            strCentroCosto: "",
            strValor: "0",
            arrLineas: [],
            strLetras: "",

            strModal: "",
            strBuscarModal: "",
            arrModal: [],

            // Buscar: the legacy screen opened blank; this one proposes the current month.
            objBuscar: {
                numero: filtros.get("numero") ?? "",
                concepto: filtros.get("concepto") ?? "",
                fecha_inicial: filtros.get("fecha_inicial") ?? ymd(new Date(hoy.getFullYear(), hoy.getMonth(), 1)),
                fecha_final: filtros.get("fecha_final") ?? ymd(hoy),
            },
            isBuscado: false,
            objBuscado: null,
            intResaltado: Number(params.get("recibo") ?? 0),
            arrData: [],

            // Ver
            objRecaudo: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
            strIdentificar: "porIdentificar",
            strComprobante: "",
            /** 1 crear, 2 ver, 3 buscar. */
            intTipoPagina: 0,
            /** The manual voucher as last loaded or saved. */
            strGuardado: "",
        };
    },
    computed: {
        /** Crear: something entered that leaving would lose (date and cost center are defaults). Ver: the manual voucher differs from the saved one. */
        hayCambios() {
            if (this.intTipoPagina === 1) {
                return this.objCuenta.numero !== "" || this.strConcepto.trim() !== "" || this.objTercero.documento.trim() !== "" || this.arrLineas.length > 0 || !["", "0"].includes(this.strValor);
            }
            if (this.intTipoPagina === 2) {
                return this.puedeIdentificar && huella(this.strComprobante) !== this.strGuardado;
            }
            return false;
        },
        totalLineas() {
            return this.arrLineas.reduce((total, linea) => total + Number(linea.value), 0);
        },
        /** The legacy screen let the voucher be typed only in "Identificar manual", unless the collection was already identified with none saved. */
        puedeIdentificar() {
            return this.objRecaudo !== null && this.objRecaudo.manual_mode !== "locked" && this.strIdentificar === "identificado";
        },
    },
    watch: {
        totalLineas() {
            this.actualizarLetras();
        },
    },
    mounted() {
        const pageType = Number(this.$refs.pageType.value);
        this.intTipoPagina = pageType;
        if (pageType === 1 || pageType === 2) {
            protegerSalida(() => this.hayCambios);
        }
        if (pageType === 1) {
            this.getDatosIniciales();
        } else if (pageType === 2) {
            this.getDatos(this.$refs.intConsecutivo.value);
        } else if (pageType === 3) {
            this.getBuscar();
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

        estado(estado) {
            return estados[estado] ?? { texto: estado, clase: "badge-warning" };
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
            this.objIngreso = objData.ingreso ?? { code: "", name: "" };
            this.arrCentros = objData.centros;
            // The legacy select always had a cost center chosen: the first.
            this.strCentroCosto = objData.centros.length ? objData.centros[0].code : "";
            this.strFechaBloqueo = objData.fecha_bloqueo;
            this.strVigencia = objData.vigencia;
            this.strLetras = objData.letras;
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

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.buscarModal();
        },

        async buscarModal() {
            this.isLoading = true;
            const objData = await this.post(this.strModal === "cuentas" ? "getCuentasBancarias" : "getTerceros", { buscar: this.strBuscarModal });
            this.isLoading = false;
            this.arrModal = objData.status ? objData.data : [];
        },

        elegirCuenta(cuenta) {
            this.objCuenta = { numero: cuenta.number, nombre: cuenta.account_name, cuenta_contable: cuenta.account, tercero: cuenta.holder };
            this.strModal = "";
        },

        elegirTercero(item) {
            this.objTercero = { documento: item.document, nombre: item.name };
            this.strModal = "";
        },

        agregarLinea() {
            if (this.objIngreso.code === "" || !(parseFloat(this.strValor) > 0)) {
                this.alerta("Falta informacion para poder Agregar");
                return;
            }
            this.arrLineas.push({ code: this.objIngreso.code, name: this.objIngreso.name, value: this.strValor });
            this.strValor = "";
        },

        async eliminarLinea(index) {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Esta Seguro de Eliminar?",
                showDenyButton: true,
                confirmButtonText: "Eliminar",
                denyButtonText: "Cancelar",
            });
            if (result.isConfirmed) {
                this.arrLineas.splice(index, 1);
            } else if (result.isDenied) {
                this.alerta("No se elimino", "info");
            }
        },

        async save() {
            // The legacy screen compared the lock date first, then asked for the date and the bank.
            if (this.strFechaBloqueo !== "" && this.strFechaBloqueo > this.strFecha) {
                this.alerta("Fecha de documento menor que fecha de bloqueo");
                return;
            }
            if (this.strFecha === "" || this.objCuenta.nombre === "") {
                this.alerta("Falta informacion para Crear la Cuenta");
                return;
            }
            const result = await Swal.fire({
                icon: "question",
                title: "¿Esta Seguro de Guardar?",
                showDenyButton: true,
                confirmButtonText: "Guardar",
                denyButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                if (result.isDenied) {
                    this.alerta("No se guardo", "info");
                }
                return;
            }

            this.isLoading = true;
            const objData = await this.post("guardar", {
                consecutivo: this.intConsecutivo,
                fecha: this.strFecha,
                cuenta_contable: this.objCuenta.cuenta_contable,
                cuenta: this.objCuenta.numero,
                tercero_banco: this.objCuenta.tercero,
                banco: this.objCuenta.nombre,
                concepto: this.strConcepto,
                tercero: this.objTercero.documento,
                cc: this.strCentroCosto,
                valores: JSON.stringify(this.arrLineas.map((linea) => linea.value)),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            // As on the legacy screen, a saved collection opens in Ver.
            await Swal.fire({ icon: "success", title: objData.msg, text: "Ingreso No. " + objData.consecutivo, confirmButtonText: "Continuar", timer: 3000 });
            permitirSalida();
            window.location.href = urlVer + objData.consecutivo;
        },

        // ---------- Buscar ----------

        async getBuscar() {
            // The legacy screen asked for both dates or none.
            if ((this.objBuscar.fecha_inicial === "") !== (this.objBuscar.fecha_final === "")) {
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
            // Without any filter the legacy screen asked for one instead of listing.
            this.isBuscado = Object.values(this.objBuscar).some((valor) => valor !== "");
            this.objBuscado = { ...this.objBuscar };
            this.arrData = objData.data;
            const params = new URLSearchParams(this.objBuscar);
            sessionStorage.setItem(claveBusqueda, params.toString());
            if (this.intResaltado) {
                params.set("recibo", this.intResaltado);
            }
            window.history.replaceState(null, "", urlBuscar + "?" + params.toString());
        },

        verRecaudo(recaudo) {
            window.location.href = urlVer + recaudo;
        },

        async anular(recaudo) {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Seguro que quiere anular el ingreso por identificar?",
                showDenyButton: true,
                confirmButtonText: "Anular",
                denyButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                if (result.isDenied) {
                    this.alerta("No se anulo el ingreso", "info");
                }
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { recaudo: recaudo.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            // The list shows the new status, the search staying as it was.
            await this.getBuscar();
        },

        /**
         * The Excel recomputes the search on the server with the filters of
         * the last Buscar, so it lists every collection found.
         */
        excel() {
            if (!this.objBuscado) {
                this.alerta("Realice una búsqueda primero.", "warning");
                return;
            }
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/excel";
            Object.entries(this.objBuscado).forEach(([clave, valor]) => {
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

        // ---------- Ver ----------

        async getDatos(recaudo) {
            this.isLoading = true;
            const objData = await this.post("getDatos", { recaudo });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objRecaudo = objData.recaudo;
            this.strLetras = objData.letras;
            this.objVecinos = objData.vecinos;
            this.strNumero = objData.recaudo.number;
            this.strIdentificar = objData.recaudo.manual_mode === "pending" ? "porIdentificar" : "identificado";
            this.strComprobante = objData.recaudo.manual_voucher;
            this.strGuardado = huella(this.strComprobante);
        },

        /** Opens another collection: the arrows go to the one before or after, Enter to the number typed. */
        async irA(recaudo) {
            const numero = String(recaudo ?? "").trim();
            if (numero === "" || numero === String(this.objRecaudo.number)) {
                this.strNumero = this.objRecaudo.number;
                return;
            }
            if (!(await confirmarDescartar(this.hayCambios))) {
                this.strNumero = this.objRecaudo.number;
                return;
            }
            permitirSalida();
            window.location.href = urlVer + encodeURIComponent(numero);
        },

        async guardarIdentificacion() {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Esta Seguro de Guardar Comprobante Manual?",
                showDenyButton: true,
                confirmButtonText: "Guardar",
                denyButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardarIdentificacion", { recaudo: this.objRecaudo.number, comprobante: this.strComprobante });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, confirmButtonText: "Continuar", timer: 3000 });
            await this.getDatos(this.objRecaudo.number);
        },

        pdf() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/pdf";
            const input = document.createElement("input");
            input.type = "hidden";
            input.name = "recaudo";
            input.value = this.objRecaudo.number;
            form.appendChild(input);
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
