/**
 * Presupuesto > Gestión CDP > Certificado de disponibilidad presupuestal:
 * makes the CDP (201) of a pending CDP request and reverses a CDP in full
 * (401) or in part (402). The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpSolicitudController.php;
 * the CDP to reverse is read through CdpBasicoController, as the CDP básico
 * screen reads it. The lines of the CDP are the request's: the server reads
 * them again when it saves and checks every rule (see docs/es/presupuesto/cdp-solicitud.md).
 */
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/presupuesto/procesos/cdp/solicitud/";
const urlBasico = base_url + "/presupuesto/procesos/cdp/basico/";
const urlVer = base_url + "/presupuesto/procesos/cdp/ver/";

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** d/m/Y of a Y-m-d date, the format the server reads. */
const dmy = (fecha) => (fecha ? fecha.split("-").reverse().join("/") : "");

/** Two decimals and comma thousands. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Comma thousands for an amount as it is typed, keeping its decimals as typed. */
const conMiles = (valor) => {
    const [entero, ...decimales] = String(valor ?? "").split(".");
    const miles = entero.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    return decimales.length ? miles + "." + decimales.join("") : miles;
};

const app = {
    data() {
        return {
            isLoading: false,
            arrTiposMovimiento: [],
            strTipoMovimiento: "",

            // Crear
            arrSolicitudes: [],
            strBuscarSolicitud: "",
            objSolicitud: null,
            arrLineas: [],
            strFecha: ymd(new Date()),
            strSolicita: "",
            strObjeto: "",

            // Reversar
            strFechaReversion: ymd(new Date()),
            strCdpReversion: "",
            strDescripcion: "",
            objCdp: null,
            arrLineasReversion: [],
            objValoresReversion: {},

            // Pickers
            strModal: "",
            strBuscarModal: "",
            arrCdps: [],
        };
    },
    computed: {
        /** Whether the user has written something that leaving the page would lose. */
        hayCambios() {
            return this.objSolicitud !== null || this.strSolicita.trim() !== "" || this.strObjeto.trim() !== "" || this.objCdp !== null || this.strDescripcion.trim() !== "";
        },
        vigencia() {
            return this.strFecha.slice(0, 4);
        },
        vigenciaReversion() {
            return this.strFechaReversion.slice(0, 4);
        },
        totalLineas() {
            return this.arrLineas.reduce((total, linea) => total + Number(linea.value), 0);
        },
        totalReversion() {
            return this.arrLineasReversion.reduce((total, linea) => total + Number(this.objValoresReversion[linea.id] || 0), 0);
        },
        /** The pending requests whose number or purpose contain the search, as the legacy picker filtered them. */
        solicitudesFiltradas() {
            const texto = this.strBuscarSolicitud.trim().toLowerCase();
            if (texto === "") {
                return this.arrSolicitudes;
            }
            return this.arrSolicitudes.filter((solicitud) => String(solicitud.number).includes(texto) || solicitud.purpose.toLowerCase().includes(texto));
        },
    },
    watch: {
        strTipoMovimiento() {
            this.limpiarReversion();
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        this.getDatosIniciales();
    },
    methods: {
        async post(url, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            try {
                const response = await fetch(url, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
        },

        soloDecimal(valor) {
            const limpio = String(valor ?? "").replace(/[^0-9.]/g, "");
            const [entero, ...decimales] = limpio.split(".");
            return decimales.length ? entero + "." + decimales.join("") : entero;
        },

        conMiles(valor) {
            return conMiles(valor);
        },

        /**
         * Keeps the typed amount without commas in objeto[campo] and shows it
         * with comma thousands, leaving the cursor after the same digit.
         */
        escribirMonto(evento, objeto, campo) {
            const input = evento.target;
            const cursor = input.selectionStart ?? input.value.length;
            const digitosAntes = input.value.slice(0, cursor).replace(/[^0-9.]/g, "").length;
            const limpio = this.soloDecimal(input.value);
            const mostrado = conMiles(limpio);
            objeto[campo] = limpio;
            input.value = mostrado;
            let posicion = 0;
            for (let contados = 0; posicion < mostrado.length && contados < digitosAntes; posicion++) {
                if (/[0-9.]/.test(mostrado[posicion])) {
                    contados++;
                }
            }
            input.setSelectionRange(posicion, posicion);
        },

        fechaDmy(fecha) {
            return dmy(fecha);
        },

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post(urlBase + "datos-iniciales");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrTiposMovimiento = objData.tipos_movimiento;
            this.strTipoMovimiento = this.arrTiposMovimiento[0]?.code ?? "";
        },

        // ---------- Crear ----------

        async abrirSolicitudes() {
            this.strModal = "solicitud";
            this.strBuscarSolicitud = "";
            this.arrSolicitudes = [];
            this.isLoading = true;
            const objData = await this.post(urlBase + "solicitudes");
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrSolicitudes = objData.data;
        },

        /** Loads the request's lines; who requests and the purpose start as the request's area and purpose. */
        async elegirSolicitud(solicitud) {
            this.strModal = "";
            this.objSolicitud = null;
            this.arrLineas = [];
            this.isLoading = true;
            const objData = await this.post(urlBase + "solicitud", { request_id: solicitud.id });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objSolicitud = objData.solicitud;
            this.arrLineas = objData.lineas;
            this.strSolicita = objData.solicitud.areaName;
            this.strObjeto = objData.solicitud.purpose;
        },

        // ---------- Reversar ----------

        limpiarReversion() {
            this.strCdpReversion = "";
            this.objCdp = null;
            this.arrLineasReversion = [];
            this.objValoresReversion = {};
        },

        abrirCdps() {
            if (this.strFechaReversion === "") {
                this.alerta("Falta escoger la fecha de reversión.", "warning");
                return;
            }
            this.strModal = "cdp";
            this.strBuscarModal = "";
            this.buscarCdps();
        },

        async buscarCdps() {
            this.arrCdps = [];
            this.isLoading = true;
            const objData = await this.post(urlBasico + "cdps-reversibles", { fiscal_year: this.vigenciaReversion, keyword: this.strBuscarModal });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCdps = objData.data;
        },

        async elegirCdp(cdp) {
            this.strModal = "";
            this.strCdpReversion = String(cdp.number);
            await this.getCdp();
        },

        async getCdp() {
            const numero = this.strCdpReversion;
            this.objCdp = null;
            this.arrLineasReversion = [];
            this.objValoresReversion = {};
            if (numero === "") {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(urlBasico + "cdp", { fiscal_year: this.vigenciaReversion, cdp: numero });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg, "warning");
                this.strCdpReversion = "";
                return;
            }
            this.objCdp = objData.cdp;
            this.arrLineasReversion = objData.cdp.lines;
            this.objValoresReversion = Object.fromEntries(objData.cdp.lines.map((linea) => [linea.id, String(linea.balance)]));
        },

        validarValorReversion(linea) {
            const valor = Number(this.objValoresReversion[linea.id] || 0);
            if (valor > linea.balance) {
                this.alerta("Valor inválido. El valor a reversar no puede ser mayor al valor original ($" + formatNumber(linea.balance) + ")", "warning");
                this.objValoresReversion[linea.id] = String(linea.balance);
            }
        },

        // ---------- Guardar ----------

        async save() {
            const esCreacion = this.strTipoMovimiento === "201";
            if (this.strTipoMovimiento === "") {
                this.alerta("No tiene permiso para ningún movimiento de CDP.", "warning");
                return;
            }
            const faltaCrear = !this.objSolicitud || !this.arrLineas.length || this.strFecha === "" || this.strObjeto.trim() === "";
            const faltaReversar = this.strFechaReversion === "" || !this.objCdp || this.strDescripcion.trim() === "";
            if (esCreacion ? faltaCrear : faltaReversar) {
                this.alerta("Falta información para " + (esCreacion ? "guardar" : "reversar") + " el cdp. Verifique que todos los campos esten diligenciados.", "warning");
                return;
            }
            if (esCreacion && this.strFecha < this.objSolicitud.requestDate) {
                this.alerta("La fecha del CDP debe ser igual o mayor a la fecha de la solicitud (" + dmy(this.objSolicitud.requestDate) + ").", "warning");
                return;
            }
            const confirmacion = await Swal.fire({
                title: esCreacion ? "¿Está seguro de guardar?" : "¿Está seguro de reversar?",
                text: esCreacion ? "Guardar el cdp de la solicitud " + this.objSolicitud.number + ", confirme los campos." : "Reversar el cdp, confirme los campos.",
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: esCreacion ? "Sí, guardar" : "Sí, reversar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }

            this.isLoading = true;
            const objData = esCreacion
                ? await this.post(urlBase + "guardar", {
                      request_id: this.objSolicitud.id,
                      date: dmy(this.strFecha),
                      requested_by: this.strSolicita,
                      purpose: this.strObjeto,
                  })
                : await this.post(urlBase + "reversar", {
                      movement_type: this.strTipoMovimiento,
                      date: dmy(this.strFechaReversion),
                      cdp: this.objCdp.number,
                      description: this.strDescripcion,
                      values: JSON.stringify(this.objValoresReversion),
                  });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            const vigencia = esCreacion ? this.vigencia : this.vigenciaReversion;
            permitirSalida();
            window.location.href = urlVer + objData.consecutivo + "?vigencia=" + vigencia;
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
