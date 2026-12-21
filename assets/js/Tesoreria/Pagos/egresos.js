/**
 * Tesorería > Pago > Egresos CCPET: crear (tipo_pagina 1), ver (2), buscar
 * (3) and editar (4). The data comes from
 * app/Http/Controllers/Tesoreria/Pagos/EgresosController.php, which reads
 * and saves it through Modules\Tesoreria\Egreso (see docs/es/tesoreria/egresos.md).
 */
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/tesoreria/pagos/egresos/";
const urlVer = urlBase + "ver/";

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

const estados = {
    S: { clase: "badge-success" },
    N: { clase: "badge-danger" },
    R: { clase: "badge-warning" },
};

/** Y-m-d of a date in the browser's local time (toISOString() would shift it to UTC). */
const fechaLocal = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
const hoy = new Date();

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,

            // Crear
            strFecha: fechaLocal(hoy),
            strOrden: "",
            objOrden: null,
            strConcepto: "",
            strTipoPago: "",
            objCuenta: null,
            strDocumento: "",
            strMedio: "",
            arrMedios: [],
            objCaja: { account: "", name: "" },
            arrOrdenes: [],
            arrCuentas: [],
            strModal: "",
            strBuscarModal: "",

            // Buscar: on opening it lists the disbursements of this year (January 1 to today).
            objBuscar: { texto: "", tercero: "", orden: "", estado: "", fecha_inicial: `${hoy.getFullYear()}-01-01`, fecha_final: fechaLocal(hoy) },
            strPorPagina: "25",
            objBuscado: null,
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver / Editar
            objEgreso: null,
            objVecinos: { previous: null, next: null },
            isCambiable: false,
            strNumero: "",
            strError: "",
            isReversion: false,
            strFechaReversion: "",
            strDescripcion: "",
            strGuardado: "",
        };
    },
    computed: {
        /** Editable values of the disbursement being edited (date and concept). */
        huellaEgreso() {
            return huella({ fecha: this.strFecha, concepto: this.strConcepto });
        },
        /**
         * Create: the user chose an order or wrote something (the default date does not count).
         * Edit: date or concept differ from the last load or save. Ver and buscar have nothing to lose.
         */
        hayCambios() {
            if (this.intTipoPagina === 1) {
                return this.strOrden.trim() !== "" || this.objOrden !== null || this.strConcepto.trim() !== "" || this.strTipoPago !== "" || this.strDocumento.trim() !== "" || this.strMedio !== "" || this.objCuenta !== null;
            }
            return this.intTipoPagina === 4 && this.strGuardado !== "" && this.huellaEgreso !== this.strGuardado;
        },
        cuentasFiltradas() {
            const buscar = this.strBuscarModal.trim().toLowerCase();
            return this.arrCuentas.filter((e) => buscar === "" || [e.number, e.bank, e.account, e.name].some((v) => String(v).toLowerCase().includes(buscar)));
        },
        /** At most five page buttons around the current page. */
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
        protegerSalida(() => this.hayCambios);
        if (pageType === 1) {
            this.getDatosIniciales();
        } else if (pageType === 2 || pageType === 4) {
            this.getDatos(this.$refs.intConsecutivo.value, pageType === 4);
        } else if (pageType === 3) {
            this.getBusqueda(1);
        }
    },
    methods: {
        async post(metodo, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            try {
                const response = await fetch(urlBase + metodo, { method: "POST", body: formData });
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
            const result = await Swal.fire({ icon: "warning", title: titulo, text: texto, showCancelButton: true, confirmButtonText: "Sí", cancelButtonText: "No, cancelar" });
            return result.isConfirmed;
        },

        estado(estado) {
            return estados[estado] ?? { clase: "badge-secondary" };
        },

        /** Y-m-d → d/m/Y. */
        fechaCorta(fecha) {
            const partes = String(fecha ?? "").split("-");
            return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : fecha;
        },

        enviarFormulario(metodo, datos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + metodo;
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

        // ---------- Crear ----------

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.strFecha = objData.fecha;
            this.arrMedios = objData.medios;
            this.objCaja = objData.caja;
        },

        abrirOrdenes() {
            this.strModal = "ordenes";
            this.strBuscarModal = "";
            this.getOrdenes();
        },

        async getOrdenes() {
            this.isLoading = true;
            const objData = await this.post("ordenes", { buscar: this.strBuscarModal });
            this.isLoading = false;
            this.arrOrdenes = objData.status ? objData.ordenes : [];
        },

        async elegirOrden(numero) {
            this.strModal = "";
            const orden = String(numero ?? "").trim();
            if (orden === "") {
                this.objOrden = null;
                return;
            }
            this.isLoading = true;
            const objData = await this.post("orden", { orden });
            this.isLoading = false;
            if (!objData.status) {
                this.objOrden = null;
                this.strOrden = "";
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objOrden = objData.orden;
            this.strOrden = objData.orden.number;
            this.strConcepto = objData.orden.concept;
            this.objCuenta = null;
            this.strDocumento = "";
            this.strMedio = "";
            this.strTipoPago = objData.orden.paid_through_medium ? "medio" : "";
            this.arrCuentas = [];
        },

        cambiarTipoPago() {
            this.objCuenta = null;
            this.strDocumento = "";
            this.arrCuentas = [];
        },

        async abrirCuentas() {
            this.strModal = "cuentas";
            this.strBuscarModal = "";
            this.isLoading = true;
            const objData = await this.post("cuentas", { tipo_pago: this.strTipoPago, orden: this.objOrden?.number ?? "" });
            this.isLoading = false;
            this.arrCuentas = objData.status ? objData.cuentas : [];
        },

        /** For a cheque, proposes the first unused cheque of the account, as the legacy screen did. */
        async elegirCuenta(cuenta) {
            this.objCuenta = cuenta;
            this.strModal = "";
            if (this.strTipoPago === "cheque") {
                const objData = await this.post("cheque", { cuenta_bancaria: cuenta.number });
                this.strDocumento = objData.status ? objData.cheque : "";
            }
        },

        async save() {
            if (!this.objOrden) {
                this.alerta("Seleccione la orden de pago.", "warning");
                return;
            }
            if (this.objOrden.lines_total <= 0) {
                this.alerta("No hay saldo en dicha orden de pago", "warning");
                return;
            }
            const completo = {
                cheque: this.objCuenta && this.strDocumento.trim() !== "",
                transferencia: this.objCuenta && this.strDocumento.trim() !== "",
                caja: true,
                medio: this.strMedio !== "",
            }[this.strTipoPago];
            if (this.strFecha === "" || this.strConcepto.trim() === "" || !completo) {
                this.alerta("Falta información para guardar el egreso.", "warning");
                return;
            }
            // Asks before saving (the legacy screen saved and then asked).
            if (!(await this.confirmar("¿Esta seguro de guardar?", "Egreso de la orden " + this.objOrden.number + " por $" + formatNumber(this.objOrden.net_value)))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", {
                fecha: this.strFecha,
                orden: this.objOrden.number,
                tipo_pago: this.strTipoPago,
                cuenta_bancaria: this.objCuenta?.number ?? "",
                documento: this.strDocumento,
                medio: this.strMedio,
                concepto: this.strConcepto,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlVer + objData.consecutivo;
        },

        // ---------- Buscar ----------

        async getBusqueda(pagina) {
            this.isLoading = true;
            const objData = await this.post("busqueda", { ...this.objBuscar, pagina, por_pagina: this.strPorPagina });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.isBuscado = true;
            this.objBuscado = { ...this.objBuscar };
            this.arrData = objData.data;
            this.intTotal = objData.total;
            this.intPagina = pagina;
            this.intPaginas = objData.paginas;
        },

        verEgreso(numero) {
            window.location.href = urlVer + numero;
        },

        async anular(egreso) {
            if (!(await this.confirmar("¿Estás segur@ de anular?", "Egreso " + egreso.number + ": también se anula su comprobante contable y la orden de pago vuelve a quedar por pagar."))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { egreso: egreso.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: "Anulado", text: objData.msg, confirmButtonText: "Continuar", timer: 2000 });
            await this.getBusqueda(this.intPagina);
        },

        /** The Excel recomputes the last search on the server with every disbursement found, not only this page. */
        excel() {
            if (!this.objBuscado) {
                this.alerta("Realice una búsqueda primero.", "warning");
                return;
            }
            this.enviarFormulario("excel", this.objBuscado);
        },

        // ---------- Ver / Editar ----------

        async getDatos(egreso, isEditar = false) {
            this.isLoading = true;
            const objData = await this.post("datos", { egreso });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            if (isEditar && !objData.puede_cambiar) {
                this.strError = "El egreso no se puede editar: no está activo o su fecha está bloqueada.";
                return;
            }
            this.objEgreso = objData.egreso;
            this.objVecinos = objData.vecinos;
            this.isCambiable = objData.puede_cambiar && this.$refs.isEditable?.value === "1";
            this.strNumero = String(objData.egreso.number);
            this.strFecha = objData.egreso.date;
            this.strConcepto = objData.egreso.concept;
            this.strFechaReversion = objData.hoy;
            this.strGuardado = this.huellaEgreso;
        },

        /** Opens another disbursement: the arrows go to the one before or after, Enter to the number typed. */
        irA(egreso) {
            const numero = String(egreso ?? "").trim();
            if (numero === "" || numero === String(this.objEgreso.number)) {
                this.strNumero = String(this.objEgreso.number);
                return;
            }
            window.location.href = urlVer + encodeURIComponent(numero);
        },

        editar() {
            window.location.href = urlBase + "editar/" + this.objEgreso.number;
        },

        abrirReversion() {
            this.strDescripcion = "";
            this.isReversion = true;
        },

        async reversar() {
            if (this.strFechaReversion < this.objEgreso.date) {
                this.alerta("La fecha de reversión no puede ser menor a la fecha de creación del documento.", "warning");
                return;
            }
            if (this.strDescripcion.trim().length <= 12) {
                this.alerta("Descripción insuficiente.", "warning");
                return;
            }
            if (!(await this.confirmar("¿Esta seguro de reversar?", "La orden de pago " + this.objEgreso.order + " vuelve a quedar por pagar."))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("reversar", { egreso: this.objEgreso.number, fecha: this.strFechaReversion, descripcion: this.strDescripcion });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.isReversion = false;
            await Swal.fire({ icon: "success", title: "Reversado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            window.location.reload();
        },

        async update() {
            if (!this.objEgreso) {
                return;
            }
            if (this.strFecha === "" || this.strConcepto.trim() === "") {
                this.alerta("Falta información para guardar el egreso.", "warning");
                return;
            }
            if (!(await this.confirmar("¿Esta seguro de guardar los cambios?"))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("actualizar", { egreso: this.objEgreso.number, fecha: this.strFecha, concepto: this.strConcepto });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlVer + objData.consecutivo;
        },

        pdf() {
            this.enviarFormulario("pdf", { egreso: this.objEgreso.number });
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
