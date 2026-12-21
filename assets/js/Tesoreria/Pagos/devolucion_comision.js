/**
 * Tesorería > Devolución de comisión: crear (tipo_pagina 1), ver
 * (tipo_pagina 2) and buscar (tipo_pagina 3). The data comes from
 * app/Http/Controllers/Tesoreria/Pagos/DevolucionComisionController.php,
 * which reads and saves it through Modules\Tesoreria\DevolucionComision as
 * the legacy teso-devolucion-comision-*.php pages did (see
 * docs/es/tesoreria/devolucion-comision.md).
 */
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/tesoreria/pagos/devolucion-comision/";
const urlVer = urlBase + "ver/";

/** Two decimals and comma thousands, as number_format() showed the amounts. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** What each status of a refund is called and painted; the legacy screens called any other "Reversado". */
const estados = {
    S: { texto: "Activo", clase: "badge-success" },
    N: { texto: "Anulado", clase: "badge-danger" },
};

/** Y-m-d of a date in the browser's local time (toISOString() would shift it to UTC). */
const fechaLocal = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");
const hoy = new Date();
/** Searches start on this year: from January 1 to today. */
const fechaInicialBusqueda = `${hoy.getFullYear()}-01-01`;
const fechaFinalBusqueda = fechaLocal(hoy);

const app = {
    data() {
        return {
            isLoading: false,
            intTipoPagina: 0,

            // Crear
            strFecha: "",
            strObligacion: "",
            objObligacion: null,
            objCuenta: null,
            strValor: "",
            strDetalle: "",
            arrObligaciones: [],
            arrCuentas: [],
            strModal: "",
            strBuscarModal: "",

            // Buscar: on opening it lists the refunds of this year (January 1 to today).
            objBuscar: {
                texto: "",
                fecha_inicial: fechaInicialBusqueda,
                fecha_final: fechaFinalBusqueda,
            },
            strPorPagina: "25",
            objBuscado: null,
            isBuscado: false,
            arrData: [],
            intTotal: 0,
            intPagina: 1,
            intPaginas: 1,

            // Ver
            objDevolucion: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
        };
    },
    computed: {
        /** Create only: something was chosen or typed (the date starts empty). Ver and buscar have nothing to lose. */
        hayCambios() {
            return this.intTipoPagina === 1 && (this.strFecha !== "" || this.objObligacion !== null || this.objCuenta !== null || this.strValor.trim() !== "" || this.strDetalle.trim() !== "");
        },
        valorNumerico() {
            return parseFloat(String(this.strValor).replace(/,/g, "")) || 0;
        },
        saldo() {
            return this.objObligacion ? this.objObligacion.value - this.valorNumerico : 0;
        },
        modalFiltrado() {
            const buscar = this.strBuscarModal.trim().toLowerCase();
            if (this.strModal === "obligaciones") {
                return this.arrObligaciones.filter((e) => buscar === "" || [e.number, e.purpose, e.third_party, e.third_party_name].some((v) => String(v).toLowerCase().includes(buscar)));
            }
            return this.arrCuentas.filter((e) => buscar === "" || [e.number, e.bank, e.type, e.account].some((v) => String(v).toLowerCase().includes(buscar)));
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
        } else if (pageType === 2) {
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

        estado(estado) {
            return estados[estado] ?? { texto: "Reversado", clase: "badge-warning" };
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
            this.arrObligaciones = objData.obligaciones;
            this.arrCuentas = objData.cuentas;
        },

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
        },

        buscarObligacion() {
            const obligacion = this.arrObligaciones.find((e) => e.number === this.strObligacion.trim());
            if (obligacion) {
                this.elegirObligacion(obligacion);
                return;
            }
            this.objObligacion = null;
            this.strObligacion = "";
            this.alerta("Obligación no encontrada", "warning");
        },

        elegirObligacion(obligacion) {
            this.objObligacion = obligacion;
            this.strObligacion = obligacion.number;
            this.strModal = "";
        },

        elegirCuenta(cuenta) {
            this.objCuenta = cuenta;
            this.strModal = "";
        },

        /** Thousands separators as it is typed, at most two decimals. */
        formatearValor() {
            const limpio = String(this.strValor).replace(/[^0-9.]/g, "");
            const [entero, ...decimales] = limpio.split(".");
            const miles = entero.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            this.strValor = decimales.length ? miles + "." + decimales.join("").slice(0, 2) : miles;
        },

        async save() {
            if (!this.objObligacion || !this.objCuenta || this.strFecha === "" || this.valorNumerico <= 0 || this.strDetalle.trim() === "") {
                this.alerta("Todos los campos con (*) son obligatorios!", "warning");
                return;
            }
            if (this.valorNumerico > this.objObligacion.value) {
                this.alerta("El valor de devolución no puede ser mayor a el valor de la obligación!", "warning");
                return;
            }
            const result = await Swal.fire({
                icon: "warning",
                title: "¿Estás segur@ de guardar?",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "No, cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }

            this.isLoading = true;
            const objData = await this.post("guardar", {
                fecha: this.strFecha,
                obligacion: this.objObligacion.number,
                cuenta_bancaria: this.objCuenta.number,
                valor: this.valorNumerico,
                detalle: this.strDetalle,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            // As on the legacy screen, a saved refund opens in Ver.
            await Swal.fire({ icon: "success", title: "Guardado", text: objData.msg, confirmButtonText: "Continuar", timer: 1500 });
            permitirSalida();
            window.location.href = urlVer + objData.consecutivo;
        },

        // ---------- Buscar ----------

        async getBusqueda(pagina) {
            this.isLoading = true;
            const filtros = { ...this.objBuscar, pagina, por_pagina: this.strPorPagina };
            const objData = await this.post("busqueda", filtros);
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

        verDevolucion(numero) {
            window.location.href = urlVer + numero;
        },

        async anular(devolucion) {
            const result = await Swal.fire({
                icon: "warning",
                title: "¿Estás segur@ de anular el documento?",
                text: "Devolución " + devolucion.number + ": también se anula su comprobante contable.",
                showCancelButton: true,
                confirmButtonText: "Sí, anular",
                cancelButtonText: "No, cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { devolucion: devolucion.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: "Anulada", text: objData.msg, confirmButtonText: "Continuar", timer: 2000 });
            await this.getBusqueda(this.intPagina);
        },

        /** The Excel recomputes the last search on the server with every refund found, not only this page. */
        excel() {
            if (!this.objBuscado) {
                this.alerta("Realice una búsqueda primero.", "warning");
                return;
            }
            this.enviarFormulario("excel", this.objBuscado);
        },

        // ---------- Ver ----------

        async getDatos(devolucion) {
            this.isLoading = true;
            const objData = await this.post("datos", { devolucion });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objDevolucion = objData.devolucion;
            this.objVecinos = objData.vecinos;
            this.strNumero = String(objData.devolucion.number);
        },

        /** Opens another refund: the arrows go to the one before or after, Enter to the number typed. */
        irA(devolucion) {
            const numero = String(devolucion ?? "").trim();
            if (numero === "" || numero === String(this.objDevolucion.number)) {
                this.strNumero = String(this.objDevolucion.number);
                return;
            }
            window.location.href = urlVer + encodeURIComponent(numero);
        },

        pdf() {
            this.enviarFormulario("pdf", { devolucion: this.objDevolucion.number });
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
