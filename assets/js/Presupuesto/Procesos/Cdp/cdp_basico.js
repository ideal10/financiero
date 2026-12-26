/**
 * Presupuesto > CDP básico: creates a CDP (201) and reverses it in full
 * (401) or in part (402). The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpBasicoController.php,
 * which reads and saves it through Modules\Presupuesto\Cdp like the legacy
 * ccp-cdpbasico.php did. The screen keeps the legacy rules (see
 * docs/es/presupuesto/cdp-basico.md); the server checks every one of them again when it
 * saves.
 */
import { ElegirFecha } from "../../../Components/elegir_fecha.js";
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import { formatNumber, rubroMixin } from "./cdp_rubro.js";
const urlBase = base_url + "/presupuesto/procesos/cdp/basico/";
const urlVer = base_url + "/presupuesto/procesos/cdp/ver/";
const urlCrear = urlBase + "crear";

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** d/m/Y of a Y-m-d date, the format the server reads. */
const dmy = (fecha) => (fecha ? fecha.split("-").reverse().join("/") : "");

const app = {
    mixins: [rubroMixin],
    data() {
        return {
            isLoading: false,
            arrTiposMovimiento: [
                { code: "201", name: "Crear documento movimiento" },
                { code: "401", name: "Reversar documento total" },
                { code: "402", name: "Reversar documento parcial" },
            ],
            strTipoMovimiento: "201",

            // Crear
            intConsecutivo: "",
            strFecha: ymd(new Date()),
            /** La del último documento de la vigencia; vacía si no limita. */
            strFechaMinima: "",
            strSolicita: "",
            strObjeto: "",
            arrLineas: [],

            // Reversar
            strFechaReversion: ymd(new Date()),
            strCdpReversion: "",
            strDescripcion: "",
            objCdp: null,
            arrLineasReversion: [],
            objValoresReversion: {},
        };
    },
    computed: {
        /** Whether the user has written something that leaving the page would lose. */
        hayCambios() {
            return this.strSolicita.trim() !== "" || this.strObjeto.trim() !== "" || this.strRubro !== "" || this.objRubro !== null || this.arrLineas.length > 0 || this.objCdp !== null || this.strDescripcion.trim() !== "";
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
        async post(ruta, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            try {
                const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        alerta(texto, icono = "error") {
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
        },

        fechaDmy(fecha) {
            return dmy(fecha);
        },

        // ---------- Crear ----------

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales", { fiscal_year: this.vigencia });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.usarListasRubro(objData);
            this.intConsecutivo = objData.consecutivo;
            this.strFechaMinima = objData.fecha_minima ?? "";
        },

        async cambiarFecha() {
            const objData = await this.post("consecutivo", { fiscal_year: this.vigencia });
            if (objData.status) {
                this.intConsecutivo = objData.consecutivo;
                this.strFechaMinima = objData.fecha_minima ?? "";
            }
            this.calcularSaldo();
        },

        /** The fiscal year the line form reads balances for. */
        vigenciaRubro() {
            return this.vigencia;
        },

        /** The lines that draw on the balances the line form shows. */
        lineasDelSaldo() {
            return this.arrLineas;
        },

        agregarLinea() {
            const linea = this.lineaCapturada(this.arrLineas);
            if (linea) {
                this.arrLineas.push(linea);
                this.objLinea.value = "";
            }
        },

        // ---------- Reversar ----------

        limpiarReversion() {
            this.strCdpReversion = "";
            this.objCdp = null;
            this.arrLineasReversion = [];
            this.objValoresReversion = {};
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
            const objData = await this.post("cdp", { fiscal_year: this.vigenciaReversion, cdp: numero });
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

        // ---------- Pickers (the line's come from cdp_rubro.js) ----------

        puedeAbrirModal(modal) {
            if (modal === "cdp" && this.strFechaReversion === "") {
                this.alerta("Falta escoger la fecha de reversión.", "warning");
                return false;
            }
            return true;
        },

        /** The search window of the CDPs a reversal may take. */
        async buscarModalExtra(modal, palabra) {
            if (modal !== "cdp") {
                return null;
            }
            const objData = await this.post("cdps-reversibles", { fiscal_year: this.vigenciaReversion, keyword: palabra });
            if (objData.status) {
                objData.data = objData.data.map((cdp) => ({ code: String(cdp.number), name: cdp.purpose, balance: cdp.balance }));
            }
            return objData;
        },

        async elegirModalExtra(modal, item) {
            if (modal !== "cdp") {
                return false;
            }
            this.strCdpReversion = item.code;
            await this.getCdp();
            return true;
        },

        // ---------- Guardar ----------

        async save() {
            const esCreacion = this.strTipoMovimiento === "201";
            if (esCreacion ? this.strFecha === "" || this.strObjeto.trim() === "" || !this.arrLineas.length : this.strFechaReversion === "" || !this.objCdp || this.strDescripcion.trim() === "") {
                this.alerta("Falta información para " + (esCreacion ? "guardar" : "reversar") + " el cdp. Verifique que todos los campos esten diligenciados.", "warning");
                return;
            }
            const confirmacion = await Swal.fire({
                title: esCreacion ? "¿Está seguro de guardar?" : "¿Está seguro de reversar?",
                text: esCreacion ? "Guardar el cdp, confirme los campos." : "Reversar el cdp, confirme los campos.",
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
                ? await this.post("guardar", {
                      date: dmy(this.strFecha),
                      requested_by: this.strSolicita,
                      purpose: this.strObjeto,
                      lines: JSON.stringify(this.arrLineas.map(({ names, ...linea }) => linea)),
                  })
                : await this.post("reversar", {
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
App.component("elegir-fecha", ElegirFecha);
App.mount("#myapp");
