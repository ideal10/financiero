/**
 * Presupuesto > Registro presupuestal > Básico: makes the RP (201) of a CDP,
 * straight or through a contract registration (configbasica.version 2), and
 * reverses an RP in full (401) or in part (402). The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/RegistroPresupuestal/RpBasicoController.php,
 * which reads the CDP lines again when it saves and checks every rule (see
 * docs/es/presupuesto/rp-basico.md).
 */
import { ElegirFecha } from "../../../Components/elegir_fecha.js";
import { SelectorTercero } from "../../../Components/selector_tercero.js";
import { EstadoFormulario, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
const urlBase = base_url + "/presupuesto/procesos/registro-presupuestal/basico/";
const urlVer = base_url + "/presupuesto/procesos/registro-presupuestal/ver/";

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

/** Rounds to cents, to compare amounts. */
const centavos = (valor) => Math.round(Number(valor || 0) * 100);

/** El nombre corto de cada movimiento, qué hace y la ayuda de arriba. */
const MOVIMIENTOS = {
    201: { nombre: "Crear", detalle: "Registrar el compromiso de un CDP", ayuda: "Escoja de dónde sale el RP, revise el beneficiario y ajuste el valor de cada rubro. El número definitivo se asigna al guardar." },
    401: { nombre: "Reversar todo", detalle: "Quitar todo el saldo de un RP", ayuda: "Escoja la fecha y el RP: se reversa todo el saldo de cada uno de sus rubros." },
    402: { nombre: "Reversar una parte", detalle: "Quitar un valor a cada rubro", ayuda: "Escoja la fecha y el RP, y escriba cuánto se reversa de cada rubro, sin pasar de su saldo." },
};

const app = {
    data() {
        return {
            descripciones: MOVIMIENTOS,
            isLoading: false,
            arrTiposMovimiento: [],
            strTipoMovimiento: "201",
            strOrigen: "cdp",

            // Crear
            strFecha: ymd(new Date()),
            /** La del último documento de la vigencia; vacía si no limita. */
            strFechaMinima: "",
            intConsecutivo: "",
            objRegistro: null,
            strCdp: "",
            objCdp: null,
            arrLineas: [],
            objValores: {},
            strContrato: "",
            strObjeto: "",
            strTercero: "",
            strNombreTercero: "",
            arrCuentasBanco: [],
            objCuentaBanco: null,

            // Reversar
            strFechaReversion: ymd(new Date()),
            strRpReversion: "",
            strDescripcion: "",
            objRp: null,
            arrLineasReversion: [],
            objValoresReversion: {},

            // Pickers
            urlTerceros: urlBase + "terceros",
            strModal: "",
            strBuscarModal: "",
            arrCdps: [],
            arrContratos: [],
            arrRps: [],
            arrCpc: [],
            objLineaCpc: null,
        };
    },
    computed: {
        /** Whether the user has written something that leaving the page would lose. */
        hayCambios() {
            return this.objRegistro !== null || this.objCdp !== null || this.strContrato.trim() !== "" || this.strObjeto.trim() !== "" || this.strTercero.trim() !== "" || this.objRp !== null || this.strDescripcion.trim() !== "";
        },
        esCreacion() {
            return this.strTipoMovimiento === "201";
        },
        esReversion() {
            return this.strTipoMovimiento === "401" || this.strTipoMovimiento === "402";
        },
        ayudaMovimiento() {
            return MOVIMIENTOS[this.strTipoMovimiento]?.ayuda ?? "";
        },
        saldoCdp() {
            return this.arrLineas.reduce((total, linea) => total + Math.max(linea.balance, 0), 0);
        },
        saldoRp() {
            return this.arrLineasReversion.reduce((total, linea) => total + Math.max(linea.balance, 0), 0);
        },
        /** La primera cuenta con valor que exige CPC y no lo tiene. */
        lineaSinCpc() {
            return this.arrLineas.find((linea) => !linea.productOrService && linea.cpcClassifier && this.valorLinea(linea) > 0 && !Object.keys(linea.cpcs).length);
        },
        /** Lo que save() exige, para mostrar qué falta antes de guardar. */
        requisitos() {
            if (!this.esCreacion) {
                return [
                    { nombre: "Fecha y RP que se reversa", listo: this.strFechaReversion !== "" && this.objRp !== null },
                    { nombre: "Descripción", listo: this.strDescripcion.trim() !== "" },
                    { nombre: "Valor a reversar", listo: this.totalReversion > 0 },
                ];
            }
            const porContrato = this.strOrigen === "contract";
            const requisitos = [
                { nombre: porContrato ? "Fecha y contrato registrado" : "Fecha y CDP", listo: this.strFecha !== "" && this.objCdp !== null && (!porContrato || this.objRegistro !== null) },
                { nombre: "Tercero", listo: this.strNombreTercero !== "" },
                { nombre: "Cuenta bancaria", listo: this.objCuentaBanco !== null },
                { nombre: "Número de contrato", listo: this.strContrato.trim() !== "" },
                { nombre: "Objeto", listo: this.strObjeto.trim() !== "" },
                { nombre: "Valor de al menos un rubro", listo: this.totalRp > 0 },
            ];
            if (this.arrLineas.some((linea) => !linea.productOrService && linea.cpcClassifier)) {
                requisitos.push({ nombre: this.lineaSinCpc ? "CPC de la cuenta " + this.lineaSinCpc.account : "CPC de las cuentas", listo: !this.lineaSinCpc });
            }
            return requisitos;
        },
        vigencia() {
            return this.strFecha.slice(0, 4);
        },
        vigenciaReversion() {
            return this.strFechaReversion.slice(0, 4);
        },
        totalRp() {
            return this.arrLineas.reduce((total, linea) => total + this.valorLinea(linea), 0);
        },
        /** Lo que el RP se aparta del valor del contrato registrado; 0 si son iguales o no hay contrato. */
        diferenciaContrato() {
            return this.objRegistro ? (centavos(this.totalRp) - centavos(this.objRegistro.value)) / 100 : 0;
        },
        totalReversion() {
            if (this.strTipoMovimiento === "401") {
                return this.arrLineasReversion.reduce((total, linea) => total + Math.max(linea.balance, 0), 0);
            }
            return this.arrLineasReversion.reduce((total, linea) => total + Number(this.objValoresReversion[linea.id] || 0), 0);
        },
        tituloModal() {
            return {
                cdp: "Disponibilidades con saldo",
                contrato: "Contratos registrados",
                banco: "Cuentas bancarias del tercero",
                rp: "RP con saldo",
                cpc: "Seleccionar CPC",
            }[this.strModal] ?? "";
        },
        /** The contract registrations whose contract, CDP, third party or purpose contain the search. */
        contratosFiltrados() {
            const texto = this.strBuscarModal.trim().toLowerCase();
            return this.arrContratos.filter((registro) =>
                texto === "" || [registro.contract, String(registro.cdp), registro.thirdParty, registro.thirdPartyName, registro.purpose].some((campo) => campo.toLowerCase().includes(texto)),
            );
        },
        rpsFiltrados() {
            const texto = this.strBuscarModal.trim().toLowerCase();
            return this.arrRps.filter((rp) => texto === "" || String(rp.number).includes(texto) || rp.purpose.toLowerCase().includes(texto));
        },
        listaModalVacia() {
            const listas = { cdp: this.arrCdps, contrato: this.contratosFiltrados, banco: this.arrCuentasBanco, rp: this.rpsFiltrados, cpc: this.arrCpc };
            return this.strModal !== "" && this.strModal !== "cpc" && !(listas[this.strModal] ?? []).length;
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
            return Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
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
            const objData = await this.post(urlBase + "datos-iniciales", { fiscal_year: this.vigencia });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrTiposMovimiento = objData.tipos_movimiento;
            this.strOrigen = objData.origen;
            this.intConsecutivo = objData.consecutivo;
            this.strFechaMinima = objData.fecha_minima ?? "";
        },

        // ---------- Pickers ----------

        abrirModal(tipo) {
            if (tipo === "rp" && this.strFechaReversion === "") {
                this.alerta("Falta escoger la fecha de reversión.", "warning");
                return;
            }
            if (tipo !== "rp" && this.strFecha === "") {
                this.alerta("Falta escoger la fecha del rp.", "warning");
                return;
            }
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.buscarModal();
            this.$nextTick(() => this.$refs.buscarModal?.focus());
        },

        cerrarModal() {
            if (this.strModal === "cpc" && this.objLineaCpc) {
                const total = this.totalCpc(this.objLineaCpc);
                if (Object.keys(this.objLineaCpc.cpcs).length && centavos(total) !== centavos(this.valorLinea(this.objLineaCpc))) {
                    this.alerta("El valor total de los códigos no coincide con el valor del rubro.", "warning");
                    return;
                }
            }
            this.strModal = "";
            this.objLineaCpc = null;
        },

        /** Loads the open picker's list; contract registrations and RPs are filtered on the screen. */
        async buscarModal() {
            const peticiones = {
                cdp: ["cdps", { date: dmy(this.strFecha), keyword: this.strBuscarModal }, "arrCdps"],
                contrato: ["contratos", { date: dmy(this.strFecha) }, "arrContratos"],
                rp: ["rps", { date: dmy(this.strFechaReversion) }, "arrRps"],
                cpc: ["cpc", { account: this.objLineaCpc?.account, keyword: this.strBuscarModal }, "arrCpc"],
            };
            const peticion = peticiones[this.strModal];
            if (!peticion || ((this.strModal === "contrato" || this.strModal === "rp") && this[peticion[2]].length && this.strBuscarModal !== "")) {
                return;
            }
            const [ruta, datos, lista] = peticion;
            this[lista] = [];
            this.isLoading = true;
            const objData = await this.post(urlBase + ruta, datos);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg, "warning");
                return;
            }
            this[lista] = objData.data;
        },

        // ---------- Crear ----------

        /** Balances depend on the date, so the CDP is read again; the year may change the number. */
        /** Reloads the CDP's balances on the new date, keeping the values written that still fit. */
        async cambiarFecha() {
            this.getDatosIniciales();
            if (this.strCdp !== "") {
                await this.getCdp(true);
            }
        },

        async elegirContrato(registro) {
            this.strModal = "";
            this.objRegistro = registro;
            this.strCdp = String(registro.cdp);
            this.strContrato = registro.contract.slice(0, 10);
            await this.getCdp();
            this.strTercero = registro.thirdParty;
            await this.getTercero(registro.bankAccount);
        },

        async elegirCdp(numero) {
            this.strModal = "";
            this.strCdp = String(numero);
            await this.getCdp();
        },

        /**
         * Loads the CDP with each line's balance on the RP's date. With keepValues (the
         * date changed), a value written before, with its CPC split, and the purpose stay
         * when the line's new balance allows it; a value over it goes back to the balance.
         */
        async getCdp(keepValues = false) {
            const anterior = keepValues && this.objCdp
                ? { valores: { ...this.objValores }, cpcs: Object.fromEntries(this.arrLineas.map((linea) => [linea.id, linea.cpcs])), objeto: this.strObjeto }
                : null;
            this.objCdp = null;
            this.arrLineas = [];
            this.objValores = {};
            if (this.strCdp === "") {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(urlBase + "cdp", { date: dmy(this.strFecha), cdp: this.strCdp });
            this.isLoading = false;
            if (!objData.status) {
                await this.alerta(objData.msg, "warning");
                this.strCdp = "";
                this.objRegistro = null;
                return;
            }
            this.objCdp = objData.cdp;
            this.arrLineas = objData.cdp.lines.map((linea) => ({ ...linea, cpcs: {} }));
            this.objValores = Object.fromEntries(objData.cdp.lines.map((linea) => [linea.id, String(Math.max(linea.balance, 0))]));
            this.strObjeto = objData.cdp.purpose;
            if (anterior) {
                this.conservarValores(anterior);
            }
        },

        /** Puts back the values written before a date change that fit the new balances, and says which did not. */
        conservarValores(anterior) {
            const ajustadas = [];
            this.arrLineas.forEach((linea) => {
                if (!(linea.id in anterior.valores)) {
                    return;
                }
                if (centavos(Number(anterior.valores[linea.id] || 0)) <= centavos(Math.max(linea.balance, 0))) {
                    this.objValores[linea.id] = anterior.valores[linea.id];
                    linea.cpcs = anterior.cpcs[linea.id] || {};
                } else if (centavos(Number(anterior.valores[linea.id] || 0)) !== centavos(Math.max(linea.balance, 0))) {
                    ajustadas.push(linea.account);
                }
            });
            this.strObjeto = anterior.objeto;
            if (ajustadas.length) {
                this.alerta("Con la nueva fecha el saldo no alcanza para el valor escrito en " + ajustadas.join(", ") + ". Se dejó el saldo disponible.", "warning");
            }
        },

        valorLinea(linea) {
            return Number(this.objValores[linea.id] || 0);
        },

        porcentaje(valor, total) {
            return total > 0 ? Math.min(Math.round((valor / total) * 100), 100) : 0;
        },

        /** Cada rubro con todo su saldo, como al escoger el CDP. */
        registrarTodo() {
            this.arrLineas.forEach((linea) => {
                this.objValores[linea.id] = String(Math.max(linea.balance, 0));
            });
        },

        ponerEnCero() {
            this.arrLineas.forEach((linea) => {
                this.objValores[linea.id] = "";
            });
        },

        validarValor(linea) {
            if (centavos(this.valorLinea(linea)) > centavos(linea.balance)) {
                this.alerta("El valor no puede ser mayor al disponible ($" + formatNumber(linea.balance) + ").", "warning");
                this.objValores[linea.id] = String(Math.max(linea.balance, 0));
            }
        },

        elegirTercero(tercero) {
            this.strTercero = tercero.document;
            this.getTercero();
        },

        /** Loads the third party's name and bank accounts, picking the given account when it is one of them. */
        async getTercero(cuentaPreferida = "") {
            this.strNombreTercero = "";
            this.arrCuentasBanco = [];
            this.objCuentaBanco = null;
            if (this.strTercero.trim() === "") {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(urlBase + "tercero", { document: this.strTercero });
            this.isLoading = false;
            if (!objData.status) {
                await this.alerta(objData.msg, "warning");
                this.strTercero = "";
                return;
            }
            this.strNombreTercero = objData.nombre;
            this.arrCuentasBanco = objData.cuentas;
            this.objCuentaBanco = objData.cuentas.find((cuenta) => cuenta.number === cuentaPreferida) ?? (objData.cuentas.length === 1 ? objData.cuentas[0] : null);
            if (objData.comisiones_pendientes) {
                this.alerta("El tercero tiene cuentas por legalizar.", "warning");
            }
        },

        abrirCuentasBanco() {
            if (this.strNombreTercero === "") {
                this.alerta("Seleccionar primero el tercero.", "warning");
                return;
            }
            this.strModal = "banco";
        },

        elegirCuentaBanco(cuenta) {
            this.objCuentaBanco = cuenta;
            this.strModal = "";
        },

        abrirCpc(linea) {
            this.objLineaCpc = linea;
            this.strModal = "cpc";
            this.strBuscarModal = "";
            this.buscarModal();
        },

        agregarCpc(cpc) {
            if (!this.objLineaCpc.cpcs[cpc.code]) {
                const restante = this.valorLinea(this.objLineaCpc) - this.totalCpc(this.objLineaCpc);
                this.objLineaCpc.cpcs[cpc.code] = { name: cpc.name, value: String(Math.max(Math.round(restante * 100) / 100, 0)) };
            }
        },

        quitarCpc(codigo) {
            delete this.objLineaCpc.cpcs[codigo];
        },

        totalCpc(linea) {
            return Object.values(linea.cpcs).reduce((total, cpc) => total + Number(cpc.value || 0), 0);
        },

        // ---------- Reversar ----------

        limpiarReversion() {
            this.strRpReversion = "";
            this.objRp = null;
            this.arrLineasReversion = [];
            this.objValoresReversion = {};
            this.arrRps = [];
        },

        async elegirRp(numero) {
            this.strModal = "";
            this.strRpReversion = String(numero);
            await this.getRp();
        },

        /**
         * A new reversal date of the same year keeps the RP and the values written that
         * still fit its balances; another year clears the reversal.
         */
        async cambiarFechaReversion() {
            if (!this.objRp || this.strFechaReversion.slice(0, 4) !== String(this.objRp.date).slice(0, 4)) {
                this.limpiarReversion();
                return;
            }
            await this.getRp(true);
        },

        async getRp(keepValues = false) {
            const anteriores = keepValues ? { ...this.objValoresReversion } : {};
            const numero = this.strRpReversion;
            this.objRp = null;
            this.arrLineasReversion = [];
            this.objValoresReversion = {};
            if (numero === "") {
                return;
            }
            if (this.strFechaReversion === "") {
                this.alerta("Falta escoger la fecha de reversión.", "warning");
                this.strRpReversion = "";
                return;
            }
            this.isLoading = true;
            const objData = await this.post(urlBase + "rp", { date: dmy(this.strFechaReversion), rp: numero });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg, "warning");
                this.strRpReversion = "";
                return;
            }
            this.objRp = objData.rp;
            this.arrLineasReversion = objData.rp.lines;
            this.objValoresReversion = Object.fromEntries(objData.rp.lines.map((linea) => {
                const saldo = Math.max(linea.balance, 0);
                const anterior = anteriores[linea.id];
                return [linea.id, anterior !== undefined && centavos(Number(anterior || 0)) <= centavos(saldo) ? anterior : String(saldo)];
            }));
        },

        validarValorReversion(linea) {
            const valor = Number(this.objValoresReversion[linea.id] || 0);
            if (centavos(valor) > centavos(linea.balance)) {
                this.alerta("Valor inválido. El valor a reversar no puede ser mayor al saldo ($" + formatNumber(linea.balance) + ").", "warning");
                this.objValoresReversion[linea.id] = String(Math.max(linea.balance, 0));
            }
        },

        // ---------- Guardar ----------

        /**
         * La alerta de que el RP no vale lo mismo que el contrato registrado.
         * Reemplaza la confirmación de guardar y pide marcar que se leyó; el
         * servidor exige la aceptación y la deja en la auditoría.
         */
        async confirmarDiferencia() {
            const diferencia = this.diferenciaContrato;
            return Swal.fire({
                title: "El valor del RP es diferente al del contrato",
                html: `<dl class="datos-rubro datos-rubro--fondo text-left">
                    <div><dt>Registro de contrato ${Number(this.objRegistro.code)}</dt><dd>$${formatNumber(this.objRegistro.value)}</dd></div>
                    <div><dt>Valor del RP</dt><dd>$${formatNumber(this.totalRp)}</dd></div>
                    <div><dt>Diferencia</dt><dd class="text-danger fw-bold">$${formatNumber(Math.abs(diferencia))} ${diferencia > 0 ? "de más" : "de menos"}</dd></div>
                </dl>
                <p>Si continúa, su aceptación queda en la auditoría.</p>`,
                icon: "warning",
                input: "checkbox",
                inputPlaceholder: "Leí la alerta y deseo continuar con este valor",
                inputValidator: (aceptado) => (aceptado ? undefined : "Marque que leyó la alerta para poder continuar."),
                showCancelButton: true,
                confirmButtonText: "Aceptar y guardar",
                cancelButtonText: "Cancelar",
            });
        },

        async save() {
            const esCreacion = this.esCreacion;
            const faltaCrear = this.strFecha === "" || !this.objCdp || this.strContrato.trim() === "" || this.strTercero.trim() === ""
                || !this.objCuentaBanco || this.strObjeto.trim() === "" || (this.strOrigen === "contract" && !this.objRegistro);
            const faltaReversar = this.strFechaReversion === "" || !this.objRp || this.strDescripcion.trim() === "";
            if (esCreacion ? faltaCrear : faltaReversar) {
                this.alerta("Falta información para " + (esCreacion ? "guardar" : "reversar") + " el rp. Verifique que todos los campos esten diligenciados.", "warning");
                return;
            }
            if (esCreacion) {
                if (this.lineaSinCpc) {
                    this.alerta("Falta agregar CPC a la cuenta " + this.lineaSinCpc.account + ".", "warning");
                    return;
                }
                if (this.totalRp <= 0) {
                    this.alerta("El rp no tiene valor. Escriba el valor de al menos una cuenta.", "warning");
                    return;
                }
            }
            const hayDiferencia = esCreacion && this.diferenciaContrato !== 0;
            const confirmacion = hayDiferencia ? await this.confirmarDiferencia() : await Swal.fire({
                title: esCreacion ? "¿Está seguro de guardar?" : "¿Está seguro de reversar?",
                text: esCreacion ? "Guardar el rp del cdp " + this.objCdp.number + " por $" + formatNumber(this.totalRp) + ", confirme los campos." : "Reversar el rp " + this.objRp.number + " por $" + formatNumber(this.totalReversion) + ", confirme los campos.",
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
                      date: dmy(this.strFecha),
                      cdp: this.objCdp.number,
                      contract: this.strContrato,
                      third_party: this.strTercero,
                      bank_account: this.objCuentaBanco.number,
                      purpose: this.strObjeto,
                      contract_registration: this.objRegistro ? this.objRegistro.code : "",
                      contract_value: this.objRegistro ? this.objRegistro.value : "",
                      difference_accepted: hayDiferencia ? "1" : "",
                      lines: JSON.stringify(
                          Object.fromEntries(
                              this.arrLineas.map((linea) => [
                                  linea.id,
                                  { value: this.objValores[linea.id] || "0", cpcs: Object.fromEntries(Object.entries(linea.cpcs).map(([codigo, cpc]) => [codigo, cpc.value || "0"])) },
                              ]),
                          ),
                      ),
                  })
                : await this.post(urlBase + "reversar", {
                      movement_type: this.strTipoMovimiento,
                      date: dmy(this.strFechaReversion),
                      rp: this.objRp.number,
                      description: this.strDescripcion,
                      values: JSON.stringify(this.strTipoMovimiento === "402" ? this.objValoresReversion : {}),
                  });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            permitirSalida();
            window.location.href = urlVer + objData.consecutivo + "?vigencia=" + (esCreacion ? this.vigencia : this.vigenciaReversion);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.component("elegir-fecha", ElegirFecha);
App.component("selector-tercero", SelectorTercero);
App.mount("#myapp");
