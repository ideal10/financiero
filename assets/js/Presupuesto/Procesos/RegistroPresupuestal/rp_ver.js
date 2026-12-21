/**
 * Presupuesto > Registro presupuestal: shows an RP movement, saves its
 * date, contract, supervisor, purpose, third party and bank account, and
 * prints it. The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/RegistroPresupuestal/RpController.php,
 * the third party and its accounts from RpBasicoController (see
 * docs/es/presupuesto/rp-ver.md). The PDF is still printed by rpPdf.php or
 * ccp-rpPdf.php, which get the fields the legacy form posted: the saved RP,
 * not what is on screen.
 */
import { EstadoFormulario, confirmarDescartar, huella, protegerSalida } from "../../../utils/cambios_sin_guardar.js";

const urlBase = base_url + "/presupuesto/procesos/registro-presupuestal/";

/** Two decimals and comma thousands. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** d/m/Y of a Y-m-d date, the format the server reads. */
const dmy = (fecha) => (fecha ? fecha.split("-").reverse().join("/") : "");

const rpVacio = () => ({
    number: 0, date: "", status: "", statusName: "", cdp: 0, cdpDate: "", requestedBy: "", contract: "", thirdParty: "", thirdPartyName: "",
    supervisor: "", supervisorName: "", bankAccount: "", bankAccountName: "", purpose: "", user: "", total: 0, lines: [],
});

/** The fields the screen saves. */
const editables = (rp) => [rp.date, rp.contract, rp.supervisor, rp.purpose, rp.thirdParty, rp.bankAccount];

const app = {
    data() {
        return {
            isLoading: false,
            intNumero: 0,
            strNumero: "",
            strVigencia: "",
            strMovimiento: "201",
            arrMovimientos: [],
            nombresMovimiento: { 201: "201 - Documento de creación", 401: "401 - Reversión total", 402: "402 - Reversión parcial" },
            estados: { S: "badge-success", C: "badge-primary", N: "badge-danger", R: "badge-danger" },
            intUltimo: 0,
            objRp: rpVacio(),
            objGuardado: rpVacio(),
            blnPuedeGuardar: false,
            objAnulacion: null,
            strLetras: "",
            strPdf: "",
            strModal: "",
            strBuscarModal: "",
            arrTerceros: [],
            arrSupervisores: [],
            arrCuentasBanco: [],
        };
    },
    computed: {
        /** Whether the RP on screen differs from the one saved. */
        hayCambios() {
            return this.blnPuedeGuardar && this.objRp.number > 0 && huella(editables(this.objRp)) !== huella(editables(this.objGuardado));
        },
        tituloModal() {
            return { tercero: "Terceros", supervisor: "Funcionarios", banco: "Cuentas bancarias del tercero" }[this.strModal] ?? "";
        },
        /** The staff members whose document, name or post contain the search. */
        supervisoresFiltrados() {
            const texto = this.strBuscarModal.trim().toLowerCase();
            return this.arrSupervisores.filter((f) => texto === "" || [f.document, f.name, f.post].some((campo) => campo.toLowerCase().includes(texto)));
        },
    },
    mounted() {
        this.strVigencia = this.$refs.vigencia.value;
        this.intNumero = Number(this.$refs.intConsecutivo.value);
        this.strNumero = String(this.intNumero);
        protegerSalida(() => this.hayCambios);
        this.getDatos();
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
            return Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
        },

        fechaDmy(fecha) {
            return dmy(fecha);
        },

        /** Moves to another number, keeping the movement when that RP has it. */
        async ir(numero) {
            if (!Number.isInteger(numero) || numero < 1 || !(await confirmarDescartar(this.hayCambios))) {
                this.strNumero = String(this.intNumero);
                return;
            }
            this.intNumero = numero;
            this.strNumero = String(numero);
            window.history.replaceState(null, "", urlBase + "ver/" + numero + "?vigencia=" + this.strVigencia);
            this.getDatos();
        },

        async cambiarMovimiento() {
            if (!(await confirmarDescartar(this.hayCambios))) {
                this.strMovimiento = this.objRp.movementType;
                return;
            }
            this.getDatos();
        },

        async getDatos() {
            this.isLoading = true;
            const objData = await this.post("datos", { fiscal_year: this.strVigencia, rp: this.intNumero, movement_type: this.strMovimiento });
            this.isLoading = false;
            this.intUltimo = objData.ultimo ?? this.intUltimo;
            this.arrCuentasBanco = [];
            if (!objData.status) {
                this.objRp = rpVacio();
                this.objAnulacion = null;
                this.objGuardado = rpVacio();
                this.arrMovimientos = [];
                this.strLetras = "";
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objRp = objData.rp;
            this.objGuardado = structuredClone(objData.rp);
            this.blnPuedeGuardar = Boolean(objData.puede_guardar);
            this.objAnulacion = objData.anulacion ?? null;
            this.arrMovimientos = objData.movimientos;
            this.strMovimiento = objData.rp.movementType;
            this.strLetras = objData.letras;
            this.strPdf = objData.pdf;
        },

        async abrirModal(tipo) {
            if (!this.objRp.number) {
                return;
            }
            this.strBuscarModal = "";
            this.strModal = tipo;
            if (tipo === "tercero") {
                this.buscarTerceros();
            } else if (!this.arrSupervisores.length) {
                const objData = await this.post("supervisores");
                this.arrSupervisores = objData.status ? objData.data : [];
            }
        },

        async buscarTerceros() {
            if (this.strModal !== "tercero") {
                return;
            }
            const objData = await this.post("basico/terceros", { keyword: this.strBuscarModal });
            this.arrTerceros = objData.status ? objData.data : [];
        },

        elegirTercero(documento) {
            this.strModal = "";
            this.objRp.thirdParty = documento;
            this.getTercero();
        },

        /** Loads the third party's name and accounts; a new third party needs its account picked again. */
        async getTercero() {
            const rp = this.objRp;
            rp.thirdPartyName = "";
            rp.bankAccount = "";
            rp.bankAccountName = "";
            this.arrCuentasBanco = [];
            if (rp.thirdParty.trim() === "") {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("basico/tercero", { document: rp.thirdParty });
            this.isLoading = false;
            if (!objData.status) {
                await this.alerta(objData.msg, "warning");
                rp.thirdParty = "";
                return;
            }
            rp.thirdPartyName = objData.nombre;
            this.arrCuentasBanco = objData.cuentas;
            if (objData.cuentas.length === 1) {
                this.elegirCuentaBanco(objData.cuentas[0]);
            }
        },

        async abrirCuentasBanco() {
            const rp = this.objRp;
            if (!rp.number) {
                return;
            }
            if (rp.thirdParty.trim() === "" || rp.thirdPartyName === "") {
                this.alerta("No hay tercero seleccionado.", "info");
                return;
            }
            if (!this.arrCuentasBanco.length) {
                this.isLoading = true;
                const objData = await this.post("basico/tercero", { document: rp.thirdParty });
                this.isLoading = false;
                this.arrCuentasBanco = objData.status ? objData.cuentas : [];
            }
            this.strModal = "banco";
        },

        elegirCuentaBanco(cuenta) {
            this.objRp.bankAccount = cuenta.number;
            this.objRp.bankAccountName = cuenta.number + " - " + cuenta.type + " - " + cuenta.bankName;
            this.strModal = "";
        },

        elegirSupervisor(funcionario) {
            this.objRp.supervisor = funcionario.document;
            this.objRp.supervisorName = funcionario.name;
            this.strModal = "";
        },

        /** The name of a supervisor typed by hand, as any third party. */
        async getSupervisor() {
            const rp = this.objRp;
            rp.supervisorName = "";
            if (rp.supervisor.trim() === "") {
                return;
            }
            const objData = await this.post("basico/tercero", { document: rp.supervisor });
            if (!objData.status) {
                await this.alerta("El supervisor no existe como tercero.", "warning");
                rp.supervisor = "";
                return;
            }
            rp.supervisorName = objData.nombre;
        },

        async save() {
            const rp = this.objRp;
            if (!rp.number) {
                return;
            }
            if (rp.date === "" || rp.thirdParty.trim() === "" || rp.thirdPartyName === "" || rp.bankAccount === "") {
                this.alerta("Faltan datos para guardar el rp. Verifique la fecha, el tercero y la cuenta bancaria.");
                return;
            }
            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Esta seguro de actualizar los datos?",
                showCancelButton: true,
                confirmButtonText: "Guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("guardar", {
                fiscal_year: this.strVigencia,
                rp: rp.number,
                movement_type: rp.movementType,
                date: dmy(rp.date),
                contract: rp.contract,
                supervisor: rp.supervisor,
                purpose: rp.purpose,
                third_party: rp.thirdParty,
                bank_account: rp.bankAccount,
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 2500 });
            this.getDatos();
        },

        /**
         * Annuls the whole RP after telling why it cannot be, or asking to
         * confirm when it can. The server checks again before annulling.
         */
        async anular() {
            const rp = this.objRp;
            if (!rp.number || !this.objAnulacion) {
                return;
            }
            if (!this.objAnulacion.posible) {
                this.alerta(this.objAnulacion.motivo, "info");
                return;
            }
            if (!(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            const confirmacion = await Swal.fire({
                title: "¿Está seguro de anular el RP Nº " + rp.number + "?",
                text: "Todas sus filas quedan anuladas, sus líneas en 0 y su CDP, si estaba completo, vuelve a quedar activo.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                confirmButtonText: "Sí, anular",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { fiscal_year: this.strVigencia, rp: rp.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 2500 });
            this.getDatos();
        },

        /**
         * Posts the fields of the legacy form to the PDF page the tenant uses,
         * with the saved RP: a date or third party changed and not saved is
         * not printed.
         */
        async pdf() {
            const rp = this.objGuardado;
            if (!rp.number) {
                return;
            }
            if (this.hayCambios) {
                const respuesta = await Swal.fire({
                    icon: "info",
                    title: "Hay cambios sin guardar",
                    text: "El PDF muestra los datos guardados. Guarde primero si quiere imprimir los cambios.",
                    showCancelButton: true,
                    confirmButtonText: "Imprimir lo guardado",
                    cancelButtonText: "Cancelar",
                });
                if (!respuesta.isConfirmed) {
                    return;
                }
            }
            const campos = {
                idcomp: rp.number,
                numero: rp.number,
                vigencia: this.strVigencia,
                fecha: rp.date,
                tipomov: rp.movementType,
                estado: rp.status,
                estadoc: rp.statusName,
                numerocdp: rp.cdp,
                fechacdp: rp.cdpDate,
                ncontrato: rp.contract,
                tercero: rp.thirdParty,
                ntercero: rp.thirdPartyName,
                supervisor: rp.supervisor,
                nsupervisor: rp.supervisorName,
                numero_banco: rp.bankAccount,
                nombre_banco: rp.bankAccountName,
                solicita: rp.requestedBy,
                objeto: rp.purpose,
                user: rp.user,
                cuentagas2: rp.total,
                letras: this.strLetras + " Pesos",
                /* ccp-rpPdf.php reads it without using it; the legacy form never sent it. */
                detallegreso: "",
            };
            const listas = {
                dtipoGasto: (l) => l.expenseType,
                dsecPresupuestal: (l) => l.budgetSection + " - " + l.budgetSectionName,
                dmedioPago: (l) => l.paymentMethod,
                dvigGasto: (l) => l.expenseValidity + " - " + l.expenseValidityName,
                dbpim: (l) => l.project,
                nombreProyecto: (l) => l.projectName,
                indpro: (l) => l.programName,
                dprogramatico: (l) => l.program,
                dcuenta: (l) => l.account + " - " + l.accountName,
                dfuente: (l) => l.source + " - " + l.sourceName,
                dproductoservicio: (l) => l.cpc,
                nomCpc: (l) => l.cpcName,
                ddivipola: (l) => l.divipola,
                dchip: (l) => l.chip,
                dvalor: (l) => l.value,
            };

            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = base_url + "/" + this.strPdf;
            const agregar = (nombre, valor) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = nombre;
                input.value = valor ?? "";
                form.appendChild(input);
            };
            Object.entries(campos).forEach(([nombre, valor]) => agregar(nombre, valor));
            rp.lines.forEach((linea) => Object.entries(listas).forEach(([nombre, valor]) => agregar(nombre + "[]", valor(linea))));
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
