/**
 * Presupuesto > CDP básico: creates a CDP (201) and reverses it in full
 * (401) or in part (402). The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpBasicoController.php,
 * which reads and saves it through Modules\Presupuesto\Cdp like the legacy
 * ccp-cdpbasico.php did. The screen keeps the legacy rules (see
 * docs/es/cdp-basico.md); the server checks every one of them again when it
 * saves.
 */
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/presupuesto/procesos/cdp/basico/";
const urlVer = base_url + "/presupuesto/procesos/cdp/ver/";
const urlCrear = urlBase + "crear";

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

/** The investment expense type, whose lines hang from a project. */
const INVERSION = "3";

/** Expense type ids the "Rubro" box names, as divideRubro() (funciones.js) read them. */
const tiposGastoRubro = { "2.1": "1", "2.2": "2", "2.4": "4" };

const lineaVacia = (linea = {}) => ({
    expense_type: linea.expense_type ?? "",
    budget_section: linea.budget_section ?? "",
    payment_method: linea.payment_method ?? "CSF",
    expense_validity: linea.expense_validity ?? "",
    project: "",
    program: "",
    account: "",
    source: "",
    value: "",
    cpc: "",
    divipola: linea.divipola ?? "",
    chip: linea.chip ?? "",
});

const app = {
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
            strSolicita: "",
            strObjeto: "",
            arrTiposGasto: [],
            arrSecciones: [],
            arrVigenciasGasto: [],
            strRubro: "",
            objLinea: lineaVacia(),
            objNombres: { cuenta: "", fuente: "", proyecto: "", programatico: "", cpc: "", divipola: "", chip: "" },
            strClasificadorCpc: "",
            numSaldo: 0,
            arrLineas: [],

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
            arrModal: [],
            titulosModal: {
                cuenta: "Cuentas CCPET",
                fuente: "Fuentes",
                proyecto: "Proyectos de inversión",
                programatico: "Indicadores programáticos MGA",
                divipola: "DIVIPOLA",
                chip: "CHIP",
                cdp: "CDP con saldo",
                "": "",
            },
            isModalCpc: false,
            strBuscarCpc: "",
            arrCpc: [],
            arrRutaCpc: [],
        };
    },
    computed: {
        /** Whether the user has written something that leaving the page would lose. */
        hayCambios() {
            return this.strSolicita.trim() !== "" || this.strObjeto.trim() !== "" || this.strRubro !== "" || this.arrLineas.length > 0 || this.objCdp !== null || this.strDescripcion.trim() !== "";
        },
        vigencia() {
            return this.strFecha.slice(0, 4);
        },
        vigenciaReversion() {
            return this.strFechaReversion.slice(0, 4);
        },
        esInversion() {
            return this.objLinea.expense_type === INVERSION;
        },
        totalLineas() {
            return this.arrLineas.reduce((total, linea) => total + Number(linea.value), 0);
        },
        /** The budget line's balance less the lines already added on it, as the server counts it. */
        saldoDisponible() {
            const clave = this.claveSaldo(this.objLinea);
            const usado = this.arrLineas.filter((linea) => this.claveSaldo(linea) === clave).reduce((total, linea) => total + Number(linea.value), 0);
            return Math.round((this.numSaldo - usado) * 100) / 100;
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

        // ---------- Crear ----------

        async getDatosIniciales() {
            this.isLoading = true;
            const objData = await this.post("datos-iniciales", { fiscal_year: this.vigencia });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrTiposGasto = objData.tipos_gasto;
            this.arrSecciones = objData.secciones;
            this.arrVigenciasGasto = objData.vigencias_gasto;
            this.intConsecutivo = objData.consecutivo;
            this.objLinea = lineaVacia({
                expense_type: this.arrTiposGasto[0]?.id,
                budget_section: this.arrSecciones[0]?.code,
                expense_validity: this.arrVigenciasGasto[0]?.id,
            });
        },

        async cambiarFecha() {
            const objData = await this.post("consecutivo", { fiscal_year: this.vigencia });
            if (objData.status) {
                this.intConsecutivo = objData.consecutivo;
            }
            this.calcularSaldo();
        },

        /** Clears the line's account, source, project and program, as changing the expense type did. */
        cambiarTipoGasto() {
            Object.assign(this.objLinea, { account: "", source: "", project: "", program: "", value: "", cpc: "" });
            Object.assign(this.objNombres, { cuenta: "", fuente: "", proyecto: "", programatico: "", cpc: "" });
            this.strClasificadorCpc = "";
            this.numSaldo = 0;
        },

        /** Fills the line from a code typed in "Rubro" (divideRubro() of funciones.js). */
        async leerRubro() {
            const partes = this.strRubro.replace(/\s+/g, "").split("-");
            this.strRubro = "";
            if (!partes[0]) {
                return;
            }
            const esFuncionamiento = partes[0].includes(".");
            const campos = esFuncionamiento
                ? ["account", "source", "budget_section", "expense_validity", "payment_method"]
                : ["program", "project", "source", "budget_section", "expense_validity", "payment_method"];
            this.objLinea.expense_type = esFuncionamiento ? tiposGastoRubro[partes[0].substring(0, 3)] ?? "" : INVERSION;
            this.cambiarTipoGasto();
            campos.forEach((campo, index) => {
                if (partes[index] !== undefined) {
                    this.objLinea[campo] = partes[index];
                }
            });
            if (esFuncionamiento) {
                await this.buscarCuenta();
            } else {
                await this.buscarCodigo("proyecto");
                await this.buscarCodigo("programatico");
            }
            await this.buscarCodigo("fuente");
        },

        async buscarCuenta() {
            this.objNombres.cuenta = "";
            this.strClasificadorCpc = "";
            if (this.objLinea.account === "") {
                this.calcularSaldo();
                return;
            }
            const objData = await this.post("cuenta", { expense_type: this.objLinea.expense_type, code: this.objLinea.account });
            if (!objData.status) {
                this.alerta(objData.msg, "warning");
                this.objLinea.account = "";
                this.calcularSaldo();
                return;
            }
            this.objLinea.account = objData.cuenta.code;
            this.objNombres.cuenta = objData.cuenta.name;
            this.strClasificadorCpc = objData.clasificador_cpc;
            this.objLinea.cpc = "";
            this.objNombres.cpc = "";
            this.calcularSaldo();
        },

        /** Looks up the name of a typed code; a wrong code is cleared. */
        async buscarCodigo(catalogo) {
            const campos = { fuente: "source", proyecto: "project", programatico: "program", cpc: "cpc", divipola: "divipola", chip: "chip" };
            const campo = campos[catalogo];
            this.objNombres[catalogo] = "";
            if (this.objLinea[campo] !== "") {
                const objData = await this.post("nombre", { catalog: catalogo, code: this.objLinea[campo] });
                if (objData.status) {
                    this.objNombres[catalogo] = objData.nombre;
                } else {
                    this.alerta(objData.msg, "warning");
                    this.objLinea[campo] = "";
                }
            }
            if (["fuente", "proyecto", "programatico"].includes(catalogo)) {
                this.calcularSaldo();
            }
        },

        async calcularSaldo() {
            const linea = this.objLinea;
            const objData = await this.post("saldo-rubro", {
                account: linea.account,
                source: linea.source,
                fiscal_year: this.vigencia,
                expense_type: linea.expense_type,
                budget_section: linea.budget_section,
                payment_method: linea.payment_method,
                expense_validity: linea.expense_validity,
                project: linea.project,
                program: linea.program,
            });
            this.numSaldo = objData.status ? Number(objData.saldo) : 0;
        },

        /** What the balance is counted by: every classifier but the account of an investment line. */
        claveSaldo(linea) {
            const inversion = linea.expense_type === INVERSION;
            return [linea.expense_type, linea.budget_section, linea.payment_method, linea.expense_validity, linea.source, inversion ? "" : linea.account, inversion ? linea.project : "", inversion ? linea.program : ""].join("|");
        },

        /** Lines that differ only in DIVIPOLA, CHIP or value are the same line. */
        claveLinea(linea) {
            return [linea.expense_type, linea.budget_section, linea.payment_method, linea.expense_validity, linea.project, linea.program, linea.account, linea.source, linea.cpc].join("|");
        },

        agregarLinea() {
            const linea = this.objLinea;
            const valor = Number(linea.value);
            const faltantes = [
                [linea.expense_type, "Falta escoger el tipo de gasto."],
                [linea.budget_section, "Falta escoger la sección presupuestal."],
                [linea.payment_method, "Falta escoger el medio de pago."],
                [linea.expense_validity, "Falta escoger la vigencia del gasto."],
                [linea.account, "Falta escoger la cuenta presupuestal CCPET."],
                [linea.source, "Falta escoger la fuente."],
                [valor > 0, "Falta digitar el valor."],
                [!this.esInversion || linea.project, "Falta escoger el proyecto de inversión."],
                [!this.esInversion || linea.program, "Falta escoger el indicador programático MGA."],
                [linea.divipola, "Falta escoger el código DIVIPOLA."],
                [linea.chip, "Falta escoger el código CHIP."],
                [this.strClasificadorCpc === "" || linea.cpc, "Falta escoger el código CPC."],
            ];
            const faltante = faltantes.find(([valorCampo]) => !valorCampo);
            if (faltante) {
                this.alerta(faltante[1], "warning");
                return;
            }
            if (valor > this.saldoDisponible) {
                this.alerta("No tiene este saldo disponible. El valor no puede ser mayor al saldo disponible ($" + formatNumber(this.saldoDisponible) + ").", "warning");
                return;
            }
            if (this.arrLineas.some((agregada) => this.claveLinea(agregada) === this.claveLinea(linea))) {
                this.alerta("Detalle repetido. Debe tener el rubro o alguno de sus clasificadores diferentes a los detalles que se han agregado.", "warning");
                return;
            }
            const tipo = this.arrTiposGasto.find((item) => item.id === linea.expense_type);
            const seccion = this.arrSecciones.find((item) => item.code === linea.budget_section);
            const vigenciaGasto = this.arrVigenciasGasto.find((item) => item.id === linea.expense_validity);
            this.arrLineas.push({
                ...linea,
                value: valor,
                names: {
                    ...this.objNombres,
                    expense_type: tipo?.name ?? "",
                    budget_section: seccion?.name ?? "",
                    expense_validity: vigenciaGasto ? vigenciaGasto.code + " - " + vigenciaGasto.name : "",
                },
            });
            this.objLinea.value = "";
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

        // ---------- Pickers ----------

        abrirModal(modal) {
            if (modal === "cdp" && this.strFechaReversion === "") {
                this.alerta("Falta escoger la fecha de reversión.", "warning");
                return;
            }
            if (modal === "programatico" && this.objLinea.project === "") {
                this.alerta("Falta escoger el proyecto de inversión.", "warning");
                return;
            }
            this.strModal = modal;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.buscarModal();
        },

        async buscarModal() {
            const palabra = this.strBuscarModal;
            const linea = this.objLinea;
            let objData;
            this.isLoading = true;
            if (this.strModal === "cuenta") {
                objData = await this.post("cuentas", { expense_type: linea.expense_type, keyword: palabra });
            } else if (this.strModal === "fuente") {
                objData = await this.post("fuentes", { account: linea.account, expense_type: linea.expense_type, project: linea.project, program: linea.program });
            } else if (this.strModal === "cdp") {
                objData = await this.post("cdps-reversibles", { fiscal_year: this.vigenciaReversion, keyword: palabra });
                if (objData.status) {
                    objData.data = objData.data.map((cdp) => ({ code: String(cdp.number), name: cdp.purpose, balance: cdp.balance }));
                }
            } else {
                objData = await this.post("listado", { catalog: this.strModal, keyword: palabra, fiscal_year: this.vigencia, project: linea.project });
            }
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrModal = objData.data;
        },

        async elegirModal(item) {
            const modal = this.strModal;
            if (modal === "cuenta") {
                if (item.type !== "C") {
                    this.alerta("Tipo de cuenta incorrecto. Escoja una cuenta de tipo C.", "warning");
                    return;
                }
                this.strModal = "";
                this.objLinea.account = item.code;
                await this.buscarCuenta();
                return;
            }
            this.strModal = "";
            if (modal === "cdp") {
                this.strCdpReversion = item.code;
                await this.getCdp();
                return;
            }
            const campos = { fuente: "source", proyecto: "project", programatico: "program", divipola: "divipola", chip: "chip" };
            this.objLinea[campos[modal]] = item.code;
            this.objNombres[modal] = item.name;
            if (modal === "proyecto") {
                this.objLinea.program = "";
                this.objNombres.programatico = "";
            }
            if (["fuente", "proyecto", "programatico"].includes(modal)) {
                this.calcularSaldo();
            }
        },

        /** The CPC of the line starts with the account's last digit. */
        seccionCpc() {
            return this.objLinea.account.slice(-1);
        },

        abrirCpc() {
            if (this.objLinea.account === "") {
                this.alerta("Falta escoger la cuenta presupuestal CCPET.", "warning");
                return;
            }
            this.isModalCpc = true;
            this.strBuscarCpc = "";
            this.arrRutaCpc = [];
            this.getHijosCpc(this.seccionCpc());
        },

        async getHijosCpc(padre) {
            this.isLoading = true;
            const objData = await this.post("cpc", { classifier: this.strClasificadorCpc, parent: padre });
            this.isLoading = false;
            this.arrCpc = objData.status ? objData.data : [];
        },

        async buscarCpc() {
            if (this.strBuscarCpc === "") {
                this.abrirNivelCpc(null);
                return;
            }
            this.isLoading = true;
            const objData = await this.post("cpc", { classifier: this.strClasificadorCpc, section: this.seccionCpc(), keyword: this.strBuscarCpc });
            this.isLoading = false;
            this.arrRutaCpc = [];
            this.arrCpc = objData.status ? objData.data : [];
        },

        abrirNivelCpc(index) {
            this.arrRutaCpc = index === null ? [] : this.arrRutaCpc.slice(0, index + 1);
            this.getHijosCpc(index === null ? this.seccionCpc() : this.arrRutaCpc[index].code);
        },

        elegirCpc(nodo) {
            if (nodo.selectable) {
                this.objLinea.cpc = nodo.code;
                this.objNombres.cpc = nodo.name;
                this.isModalCpc = false;
                return;
            }
            this.arrRutaCpc.push(nodo);
            this.getHijosCpc(nodo.code);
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
App.mount("#myapp");
