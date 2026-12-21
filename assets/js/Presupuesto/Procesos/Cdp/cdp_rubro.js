/**
 * The budget line form of the CDP screens: the expense type, budget
 * section, expense validity, payment method, project and program
 * (investment) or account, source, CPC, DIVIPOLA, CHIP, the available
 * balance and the value, with their search windows. CDP básico (cdp_basico.js)
 * and the CDP view (cdp_ver.js) mix it in; it reads its lists and balances
 * from CdpBasicoController and checks a line as the CDP básico screen did.
 *
 * The host gives:
 * - vigenciaRubro(): the fiscal year the balance is read for;
 * - lineasDelSaldo(): the lines already on screen that draw on the same
 *   balances (as {expense_type, budget_section, payment_method,
 *   expense_validity, account, source, project, program, value});
 * - optionally puedeAbrirModal(modal), buscarModalExtra(modal, palabra)
 *   and elegirModalExtra(modal, item) for search windows of its own.
 */
export const urlRubro = base_url + "/presupuesto/procesos/cdp/basico/";

/** The investment expense type, whose lines hang from a project. */
export const INVERSION = "3";

/** Expense type ids the "Rubro" box names, as divideRubro() (funciones.js) read them. */
const tiposGastoRubro = { "2.1": "1", "2.2": "2", "2.4": "4" };

/** Two decimals and comma thousands. */
export const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Comma thousands for an amount as it is typed, keeping its decimals as typed. */
export const conMiles = (valor) => {
    const [entero, ...decimales] = String(valor ?? "").split(".");
    const miles = entero.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    return decimales.length ? miles + "." + decimales.join("") : miles;
};

export const lineaVacia = (linea = {}) => ({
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

export const rubroMixin = {
    data() {
        return {
            arrTiposGasto: [],
            arrSecciones: [],
            arrVigenciasGasto: [],
            strRubro: "",
            objLinea: lineaVacia(),
            objNombres: { cuenta: "", fuente: "", proyecto: "", programatico: "", cpc: "", divipola: "", chip: "" },
            strClasificadorCpc: "",
            numSaldo: 0,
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
        esInversion() {
            return this.objLinea.expense_type === INVERSION;
        },
        /** The budget line's balance less the lines already on screen on it, as the server counts it. */
        saldoDisponible() {
            const clave = this.claveSaldo(this.objLinea);
            const usado = this.lineasDelSaldo().filter((linea) => this.claveSaldo(linea) === clave).reduce((total, linea) => total + Number(linea.value), 0);
            return Math.round((this.numSaldo - usado) * 100) / 100;
        },
    },
    methods: {
        async postRubro(ruta, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            try {
                const response = await fetch(urlRubro + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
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

        /** Sets the lists the line picks from and a line with their first values. */
        usarListasRubro(objData) {
            this.arrTiposGasto = objData.tipos_gasto;
            this.arrSecciones = objData.secciones;
            this.arrVigenciasGasto = objData.vigencias_gasto;
            this.objLinea = lineaVacia({
                expense_type: this.arrTiposGasto[0]?.id,
                budget_section: this.arrSecciones[0]?.code,
                expense_validity: this.arrVigenciasGasto[0]?.id,
            });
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
            const objData = await this.postRubro("cuenta", { expense_type: this.objLinea.expense_type, code: this.objLinea.account });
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
                const objData = await this.postRubro("nombre", { catalog: catalogo, code: this.objLinea[campo] });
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
            const objData = await this.postRubro("saldo-rubro", {
                account: linea.account,
                source: linea.source,
                fiscal_year: this.vigenciaRubro(),
                expense_type: linea.expense_type,
                budget_section: linea.budget_section,
                payment_method: linea.payment_method,
                expense_validity: linea.expense_validity,
                project: linea.project,
                program: linea.program,
            });
            this.numSaldo = objData.status ? Number(objData.saldo) : 0;
        },

        /**
         * What the balance is counted by (SaldoRubroFilters::key()): the
         * account, or the project and program of an investment line, with
         * the source, section, payment method and expense validity. Only
         * whether the line is an investment one counts of its expense type,
         * since the account already tells the others apart.
         */
        claveSaldo(linea) {
            const inversion = linea.expense_type === INVERSION;
            return [inversion ? "I" : "", linea.budget_section, linea.payment_method, linea.expense_validity, linea.source, inversion ? "" : linea.account, inversion ? linea.project : "", inversion ? linea.program : ""].join("|");
        },

        /** Lines that differ only in DIVIPOLA, CHIP or value are the same line. */
        claveLinea(linea) {
            return [linea.expense_type, linea.budget_section, linea.payment_method, linea.expense_validity, linea.project, linea.program, linea.account, linea.source, linea.cpc].join("|");
        },

        /**
         * The line on screen, checked as the CDP básico screen checked it,
         * with the names it shows; null (after telling why) when it is
         * missing something, goes over the balance or repeats one of $lineas.
         */
        lineaCapturada(lineas) {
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
                return null;
            }
            if (valor > this.saldoDisponible) {
                this.alerta("No tiene este saldo disponible. El valor no puede ser mayor al saldo disponible ($" + formatNumber(this.saldoDisponible) + ").", "warning");
                return null;
            }
            if (lineas.some((agregada) => this.claveLinea(agregada) === this.claveLinea(linea))) {
                this.alerta("Detalle repetido. Debe tener el rubro o alguno de sus clasificadores diferentes a los detalles que se han agregado.", "warning");
                return null;
            }
            const tipo = this.arrTiposGasto.find((item) => item.id === linea.expense_type);
            const seccion = this.arrSecciones.find((item) => item.code === linea.budget_section);
            const vigenciaGasto = this.arrVigenciasGasto.find((item) => item.id === linea.expense_validity);
            return {
                ...linea,
                value: valor,
                names: {
                    ...this.objNombres,
                    expense_type: tipo?.name ?? "",
                    budget_section: seccion?.name ?? "",
                    expense_validity: vigenciaGasto ? vigenciaGasto.code + " - " + vigenciaGasto.name : "",
                },
            };
        },

        // ---------- Pickers ----------

        abrirModal(modal) {
            if (this.puedeAbrirModal && !this.puedeAbrirModal(modal)) {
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
            let objData = this.buscarModalExtra ? await this.buscarModalExtra(this.strModal, palabra) : null;
            this.isLoading = true;
            if (objData) {
                // the host answered
            } else if (this.strModal === "cuenta") {
                objData = await this.postRubro("cuentas", { expense_type: linea.expense_type, keyword: palabra });
            } else if (this.strModal === "fuente") {
                objData = await this.postRubro("fuentes", { account: linea.account, expense_type: linea.expense_type, project: linea.project, program: linea.program });
            } else {
                objData = await this.postRubro("listado", { catalog: this.strModal, keyword: palabra, fiscal_year: this.vigenciaRubro(), project: linea.project });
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
            if (this.elegirModalExtra && (await this.elegirModalExtra(modal, item))) {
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
            const objData = await this.postRubro("cpc", { classifier: this.strClasificadorCpc, parent: padre });
            this.isLoading = false;
            this.arrCpc = objData.status ? objData.data : [];
        },

        async buscarCpc() {
            if (this.strBuscarCpc === "") {
                this.abrirNivelCpc(null);
                return;
            }
            this.isLoading = true;
            const objData = await this.postRubro("cpc", { classifier: this.strClasificadorCpc, section: this.seccionCpc(), keyword: this.strBuscarCpc });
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
    },
};
