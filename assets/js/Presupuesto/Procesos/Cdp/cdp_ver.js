/**
 * Presupuesto > CDP: shows a CDP movement, saves its date, requester,
 * purpose and future years, and prints it. The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpController.php, which
 * reads and saves it through Modules\Presupuesto\Cdp like the legacy
 * ccp-cdpVisualizar.php did (see docs/es/presupuesto/cdp-ver.md). The PDF is still
 * printed by cdpPdf.php or ccp-cdpPdf.php, which get the fields the legacy
 * form posted: the saved CDP, not what is on screen.
 */
import { ElegirFecha } from "../../../Components/elegir_fecha.js";
import { EstadoFormulario, confirmarDescartar, huella, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import { INVERSION, rubroMixin } from "./cdp_rubro.js";

const urlBase = base_url + "/presupuesto/procesos/cdp/";

/** Two decimals and comma thousands. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** d/m/Y of a Y-m-d date, the format the server reads. */
const dmy = (fecha) => (fecha ? fecha.split("-").reverse().join("/") : "");

const cdpVacio = () => ({ number: 0, date: "", status: "", statusName: "", movementType: "201", requestedBy: "", purpose: "", user: "", total: 0, lines: [] });

/** What the screen saves, as last loaded or as on screen. */
const guardadoVacio = () => ({ cdp: cdpVacio(), agreementNumber: "", agreementPurpose: "", futureYears: [] });

const vigenciaFuturaVacia = () => ({ year: "", sector: "", source: "", project: "", value: "" });

const app = {
    mixins: [rubroMixin],
    data() {
        return {
            isLoading: false,
            intNumero: 0,
            strNumero: "",
            strVigencia: "",
            strMovimiento: "201",
            arrMovimientos: [],
            nombresMovimiento: { 201: "Creación", 401: "Reversión total", 402: "Reversión parcial" },
            estados: { S: "badge-success", C: "badge-primary", N: "badge-danger", R: "badge-danger" },
            intUltimo: 0,
            objCdp: cdpVacio(),
            objGuardado: guardadoVacio(),
            blnPuedeGuardar: false,
            /** El rango que admite la fecha al editar; vacías si no hay límite. */
            strFechaMinima: "",
            strFechaMaxima: "",
            objAnulacion: null,
            strLetras: "",
            strPdf: "",
            strNumeroAcuerdo: "",
            strObjetoAcuerdo: "",
            arrVigenciasFuturas: [],
            objVigenciaFutura: vigenciaFuturaVacia(),
            blnMostrarFormularioVigencia: false,
            objRubros: null,
            objSolicitud: null,
            blnEditandoRubros: false,
            arrRubrosNuevos: [],
            objSaldosRubros: {},
        };
    },
    computed: {
        /** The CDP on screen as it would be saved. */
        enPantalla() {
            return { cdp: this.objCdp, agreementNumber: this.strNumeroAcuerdo, agreementPurpose: this.strObjetoAcuerdo, futureYears: this.arrVigenciasFuturas };
        },
        /** Si los datos del CDP se pueden cambiar: hay uno en pantalla y el usuario tiene permiso de guardar. */
        blnEditable() {
            return this.blnPuedeGuardar && this.objCdp.number > 0;
        },
        totalVigenciasFuturas() {
            return this.arrVigenciasFuturas.reduce((total, linea) => total + Number(linea.value || 0), 0);
        },
        /** Whether the date, requester, purpose or future years on screen differ from the ones saved. */
        hayCambiosCabecera() {
            const editables = (g) => [g.cdp.date, g.cdp.requestedBy, g.cdp.purpose, g.agreementNumber, g.agreementPurpose, g.futureYears];
            return this.blnPuedeGuardar && this.objCdp.number > 0 && huella(editables(this.enPantalla)) !== huella(editables(this.objGuardado));
        },
        /** Whether the CDP on screen differs from the one saved. */
        hayCambios() {
            return this.hayCambiosCabecera || this.hayCambiosRubros;
        },
        /** Whether the line edit removed, changed or added a line. */
        hayCambiosRubros() {
            return this.blnEditandoRubros && (this.arrRubrosNuevos.length > 0 || this.objCdp.lines.some((linea) => linea.quitada || Number(linea.nuevoValor || 0) !== Number(linea.value)));
        },
        /** The CDP's total with the line edit on screen. */
        totalRubros() {
            const kept = this.objCdp.lines.filter((linea) => !linea.quitada).reduce((total, linea) => total + Number(linea.nuevoValor || 0), 0);
            return kept + this.arrRubrosNuevos.reduce((total, linea) => total + Number(linea.value), 0);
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
            Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "", text: texto, confirmButtonText: "Continuar" });
        },

        soloDecimal(valor) {
            const limpio = String(valor ?? "").replace(/[^0-9.]/g, "");
            const [entero, ...decimales] = limpio.split(".");
            return decimales.length ? entero + "." + decimales.join("") : entero;
        },

        /** Moves to another number, keeping the movement when that CDP has it. */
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

        /** Muestra otro movimiento del CDP. */
        elegirMovimiento(tipo) {
            if (tipo == this.strMovimiento) {
                return;
            }
            this.strMovimiento = tipo;
            this.cambiarMovimiento();
        },

        async cambiarMovimiento() {
            if (!(await confirmarDescartar(this.hayCambios))) {
                this.strMovimiento = this.objCdp.movementType;
                return;
            }
            this.getDatos();
        },

        async getDatos() {
            this.isLoading = true;
            const objData = await this.post("datos", { fiscal_year: this.strVigencia, cdp: this.intNumero, movement_type: this.strMovimiento });
            this.isLoading = false;
            this.intUltimo = objData.ultimo ?? this.intUltimo;
            if (!objData.status) {
                this.objCdp = cdpVacio();
                this.objAnulacion = null;
                this.objRubros = null;
                this.objSolicitud = null;
                this.blnEditandoRubros = false;
                this.arrRubrosNuevos = [];
                this.arrMovimientos = [];
                this.strLetras = "";
                this.strNumeroAcuerdo = "";
                this.strObjetoAcuerdo = "";
                this.arrVigenciasFuturas = [];
                this.objGuardado = guardadoVacio();
                this.alerta(objData.msg, "warning");
                return;
            }
            this.objCdp = objData.cdp;
            this.arrMovimientos = objData.movimientos;
            this.strMovimiento = objData.cdp.movementType;
            this.strLetras = objData.letras;
            this.strPdf = objData.pdf;
            const futuras = objData.cdp.futureYears;
            this.strNumeroAcuerdo = futuras?.agreementNumber ?? "";
            this.strObjetoAcuerdo = futuras?.agreementPurpose ?? "";
            this.arrVigenciasFuturas = futuras?.lines ?? [];
            this.objGuardado = JSON.parse(JSON.stringify(this.enPantalla));
            this.blnPuedeGuardar = Boolean(objData.puede_guardar);
            this.strFechaMinima = objData.fecha_minima ?? "";
            this.strFechaMaxima = objData.fecha_maxima ?? "";
            this.objAnulacion = objData.anulacion ?? null;
            this.objRubros = objData.rubros ?? null;
            this.objSolicitud = objData.solicitud ?? null;
            this.blnEditandoRubros = false;
            this.arrRubrosNuevos = [];
        },

        // ---------- Rubros ----------

        /** The fiscal year the line form reads balances for. */
        vigenciaRubro() {
            return this.strVigencia;
        },

        /** The expense type id of a stored line, which keeps its name. */
        tipoGastoDe(linea) {
            if (linea.project || linea.program) {
                return INVERSION;
            }
            return this.arrTiposGasto.find((tipo) => tipo.name.slice(0, 15) === linea.expenseType)?.id ?? "";
        },

        /**
         * What the edit on screen draws from the balances the server shows
         * (which already count the stored lines): the new lines and what
         * each kept line goes up or down.
         */
        lineasDelSaldo() {
            const cambios = this.objCdp.lines.map((linea) => ({
                expense_type: this.tipoGastoDe(linea),
                budget_section: linea.budgetSection,
                payment_method: linea.paymentMethod,
                expense_validity: linea.expenseValidity,
                account: linea.account,
                source: linea.source,
                project: linea.project,
                program: linea.program,
                cpc: linea.cpc,
                value: (linea.quitada ? 0 : Number(linea.nuevoValor || 0)) - Number(linea.value),
            }));
            return [...cambios, ...this.arrRubrosNuevos];
        },

        async editarRubros() {
            if (!this.objRubros?.posible) {
                this.alerta(this.objRubros?.motivo || "Los rubros de este CDP no se pueden modificar.", "info");
                return;
            }
            if (!this.arrTiposGasto.length) {
                this.isLoading = true;
                const objData = await this.postRubro("datos-iniciales", { fiscal_year: this.strVigencia });
                this.isLoading = false;
                if (!objData.status) {
                    this.alerta(objData.msg);
                    return;
                }
                this.usarListasRubro(objData);
            }
            this.isLoading = true;
            const objSaldos = await this.post("saldos-rubros", { fiscal_year: this.strVigencia, cdp: this.objCdp.number });
            this.isLoading = false;
            if (!objSaldos.status) {
                this.alerta(objSaldos.msg);
                return;
            }
            this.objSaldosRubros = objSaldos.saldos;
            this.objCdp.lines.forEach((linea) => {
                linea.nuevoValor = String(linea.value);
                linea.quitada = false;
            });
            this.arrRubrosNuevos = [];
            this.blnEditandoRubros = true;
            this.calcularSaldo();
        },

        /**
         * The budget line of the stored line at index: its balance as the
         * server read it (which already counts the CDP as saved) and what
         * the changes on screen add to it (negative when they free some).
         */
        usoRubro(index) {
            const cambios = this.lineasDelSaldo();
            const clave = this.claveSaldo(cambios[index]);
            const usado = cambios.filter((linea) => this.claveSaldo(linea) === clave).reduce((total, linea) => total + Number(linea.value), 0);
            return { saldo: Number(this.objSaldosRubros[this.objCdp.lines[index].id] ?? 0), usado: Math.round(usado * 100) / 100 };
        },

        /** What the budget line of the stored line at index has left with the changes on screen. */
        saldoRestante(index) {
            const { saldo, usado } = this.usoRubro(index);
            return Math.round((saldo - usado) * 100) / 100;
        },

        /**
         * Whether the changes on screen take more from the budget line of
         * the stored line at index than it has: the server refuses a budget
         * line whose total goes up and ends below zero, and lets one that
         * goes down or stays as it was through.
         */
        excedeSaldo(index) {
            const { usado } = this.usoRubro(index);
            return usado > 0 && this.saldoRestante(index) < 0;
        },

        /**
         * A stored line may go up only by what its budget line has left;
         * a higher value is brought back to the most it may take.
         */
        validarValorRubro(index) {
            const linea = this.objCdp.lines[index];
            const aumento = Number(linea.nuevoValor || 0) - Number(linea.value);
            if (aumento <= 0 || !this.excedeSaldo(index)) {
                return;
            }
            const { saldo, usado } = this.usoRubro(index);
            const maximo = Math.max(0, Math.round((aumento - usado + Math.max(0, saldo)) * 100) / 100);
            this.alerta("No tiene este saldo disponible. El aumento no puede ser mayor al saldo disponible ($" + formatNumber(maximo) + ").", "warning");
            linea.nuevoValor = String(Math.round((Number(linea.value) + maximo) * 100) / 100);
        },

        async cancelarRubros() {
            if (!(await confirmarDescartar(this.hayCambiosRubros))) {
                return;
            }
            this.blnEditandoRubros = false;
            this.arrRubrosNuevos = [];
        },

        /** Adds the line of the form, checked as CDP básico checks it. */
        agregarLinea() {
            const existentes = this.lineasDelSaldo().filter((linea, index) => index < this.objCdp.lines.length && !this.objCdp.lines[index].quitada);
            const linea = this.lineaCapturada([...existentes, ...this.arrRubrosNuevos]);
            if (linea) {
                this.arrRubrosNuevos.push(linea);
                this.objLinea.value = "";
            }
        },

        /** Whether the line edit on screen may be sent; tells why not when it may not. */
        rubrosValidos() {
            const conservadas = this.objCdp.lines.filter((linea) => !linea.quitada);
            if (!conservadas.length && !this.arrRubrosNuevos.length) {
                this.alerta("El CDP debe quedar con al menos un rubro.", "warning");
                return false;
            }
            if (conservadas.some((linea) => !(Number(linea.nuevoValor) > 0))) {
                this.alerta("El valor de cada rubro debe ser mayor a cero.", "warning");
                return false;
            }
            const sinSaldo = this.objCdp.lines.findIndex((linea, index) => !linea.quitada && this.excedeSaldo(index));
            if (sinSaldo >= 0) {
                const linea = this.objCdp.lines[sinSaldo];
                this.alerta("No tiene este saldo disponible. Los cambios en " + (linea.project ? "el proyecto " + linea.project : "la cuenta " + linea.account) + " superan lo que le queda al rubro presupuestal ($" + formatNumber(this.saldoRestante(sinSaldo)) + ").", "warning");
                return false;
            }
            return true;
        },

        /** Sends the line edit on screen: the lines kept with their values and the new ones. */
        enviarRubros() {
            return this.post("rubros", {
                fiscal_year: this.strVigencia,
                cdp: this.objCdp.number,
                lines: JSON.stringify(this.objCdp.lines.filter((linea) => !linea.quitada).map((linea) => ({ id: linea.id, value: linea.nuevoValor }))),
                new_lines: JSON.stringify(this.arrRubrosNuevos.map(({ names, ...linea }) => linea)),
            });
        },

        async guardarRubros() {
            if (!this.rubrosValidos()) {
                return;
            }
            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Guardar los cambios en los rubros del CDP Nº " + this.objCdp.number + "?",
                text: "El valor del CDP pasa a $" + formatNumber(this.totalRubros) + ".",
                showCancelButton: true,
                confirmButtonText: "Guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.enviarRubros();
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 2500 });
            this.getDatos();
        },

        agregarVigenciaFutura() {
            const linea = this.objVigenciaFutura;
            if (["year", "sector", "source", "project", "value"].some((campo) => String(linea[campo]).trim() === "")) {
                this.alerta("Por favor complete todos los campos para agregar el detalle de vigencia futura.");
                return;
            }
            this.arrVigenciasFuturas.push({ ...linea, value: Number(linea.value) });
            this.objVigenciaFutura = vigenciaFuturaVacia();
        },

        async eliminarVigenciaFutura(index) {
            const confirmacion = await Swal.fire({
                title: "¿Está seguro de eliminar este detalle de vigencia futura?",
                text: "Se quita al guardar.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, eliminarlo",
                cancelButtonText: "Cancelar",
            });
            if (confirmacion.isConfirmed) {
                this.arrVigenciasFuturas.splice(index, 1);
            }
        },

        /**
         * The toolbar's Guardar: saves the date, requester, purpose and
         * future years and, while the lines are being edited with changes,
         * the lines too (before, it saved only the header and the reload
         * dropped the line edit). The header goes only when it changed or
         * when there is no line edit, so a line edit does not trip on a
         * legacy CDP without requester.
         */
        async save() {
            const cdp = this.objCdp;
            const conRubros = this.hayCambiosRubros;
            const conCabecera = this.hayCambiosCabecera || !conRubros;
            if (!cdp.number || (conCabecera && (cdp.date === "" || cdp.requestedBy.trim() === ""))) {
                this.alerta("Faltan datos para completar el registro.");
                return;
            }
            if (conRubros && !this.rubrosValidos()) {
                return;
            }
            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Seguro que quiere guardar la información?",
                text: conRubros ? "Se guardan también los cambios en los rubros: el valor del CDP pasa a $" + formatNumber(this.totalRubros) + "." : "",
                showCancelButton: true,
                confirmButtonText: "Guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            if (conRubros) {
                const objRubros = await this.enviarRubros();
                if (!objRubros.status) {
                    this.isLoading = false;
                    this.alerta(objRubros.msg);
                    return;
                }
                if (!conCabecera) {
                    this.isLoading = false;
                    await Swal.fire({ icon: "success", title: objRubros.msg, showConfirmButton: false, timer: 2500 });
                    this.getDatos();
                    return;
                }
            }
            const objData = await this.post("guardar", {
                fiscal_year: this.strVigencia,
                cdp: cdp.number,
                movement_type: cdp.movementType,
                date: dmy(cdp.date),
                requested_by: cdp.requestedBy,
                purpose: cdp.purpose,
                agreement_number: this.strNumeroAcuerdo,
                agreement_purpose: this.strObjetoAcuerdo,
                future_years: JSON.stringify(this.arrVigenciasFuturas),
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(conRubros ? "Los rubros se guardaron, pero el resto no: " + objData.msg : objData.msg);
                if (conRubros) {
                    const { cdp: { date, requestedBy, purpose }, agreementNumber, agreementPurpose, futureYears } = JSON.parse(JSON.stringify(this.enPantalla));
                    await this.getDatos();
                    Object.assign(this.objCdp, { date, requestedBy, purpose });
                    Object.assign(this, { strNumeroAcuerdo: agreementNumber, strObjetoAcuerdo: agreementPurpose, arrVigenciasFuturas: futureYears });
                }
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 2500 });
            this.getDatos();
        },

        /**
         * Annuls the whole CDP after telling why it cannot be, or asking to
         * confirm when it can. The server checks again before annulling.
         */
        async anular() {
            const cdp = this.objCdp;
            if (!cdp.number || !this.objAnulacion) {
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
                title: "¿Está seguro de anular el CDP Nº " + cdp.number + "?",
                text: "Todas sus filas quedan anuladas, sus líneas en 0, sale de la nómina y su solicitud de CDP, si la tiene, vuelve a quedar activa.",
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
            const objData = await this.post("anular", { fiscal_year: this.strVigencia, cdp: cdp.number });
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
         * with the saved CDP: a date or future year changed and not saved is
         * not printed.
         */
        async pdf() {
            const guardado = this.objGuardado;
            const cdp = guardado.cdp;
            if (!cdp.number) {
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
                idcomp: cdp.number,
                numero: cdp.number,
                vigencia: this.strVigencia,
                fecha: cdp.date,
                tipomov: cdp.movementType,
                estado: cdp.status,
                estadoc: cdp.statusName,
                solicita: cdp.requestedBy,
                objeto: cdp.purpose,
                user: cdp.user,
                cuentagas2: cdp.total,
                letras: this.strLetras + " Pesos",
                numacuerdo: guardado.agreementNumber,
                objacuerdo: guardado.agreementPurpose,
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
            const futuras = {
                dvigenciafutura: (l) => l.year,
                dsectorfuturo: (l) => l.sector,
                dfuentefutura: (l) => l.source,
                dproyectofuturo: (l) => l.project,
                dvalorfuturo: (l) => l.value,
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
            cdp.lines.forEach((linea) => Object.entries(listas).forEach(([nombre, valor]) => agregar(nombre + "[]", valor(linea))));
            guardado.futureYears.forEach((linea) => Object.entries(futuras).forEach(([nombre, valor]) => agregar(nombre + "[]", valor(linea))));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.component("elegir-fecha", ElegirFecha);
App.mount("#myapp");
