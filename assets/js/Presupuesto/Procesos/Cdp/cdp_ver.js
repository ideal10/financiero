/**
 * Presupuesto > CDP: shows a CDP movement, saves its date, requester,
 * purpose and future years, and prints it. The data comes from
 * app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpController.php, which
 * reads and saves it through Modules\Presupuesto\Cdp like the legacy
 * ccp-cdpVisualizar.php did (see docs/es/cdp-ver.md). The PDF is still
 * printed by cdpPdf.php or ccp-cdpPdf.php, which get the fields the legacy
 * form posted: the saved CDP, not what is on screen.
 */
import { EstadoFormulario, confirmarDescartar, huella, protegerSalida } from "../../../utils/cambios_sin_guardar.js";

const urlBase = base_url + "/presupuesto/procesos/cdp/";

/** Two decimals and comma thousands. */
const formatNumber = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** d/m/Y of a Y-m-d date, the format the server reads. */
const dmy = (fecha) => (fecha ? fecha.split("-").reverse().join("/") : "");

const cdpVacio = () => ({ number: 0, date: "", status: "", statusName: "", requestedBy: "", purpose: "", user: "", total: 0, lines: [] });

/** What the screen saves, as last loaded or as on screen. */
const guardadoVacio = () => ({ cdp: cdpVacio(), agreementNumber: "", agreementPurpose: "", futureYears: [] });

const vigenciaFuturaVacia = () => ({ year: "", sector: "", source: "", project: "", value: "" });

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
            objCdp: cdpVacio(),
            objGuardado: guardadoVacio(),
            blnPuedeGuardar: false,
            objAnulacion: null,
            strLetras: "",
            strPdf: "",
            strNumeroAcuerdo: "",
            strObjetoAcuerdo: "",
            arrVigenciasFuturas: [],
            objVigenciaFutura: vigenciaFuturaVacia(),
            blnMostrarFormularioVigencia: false,
        };
    },
    computed: {
        /** The CDP on screen as it would be saved. */
        enPantalla() {
            return { cdp: this.objCdp, agreementNumber: this.strNumeroAcuerdo, agreementPurpose: this.strObjetoAcuerdo, futureYears: this.arrVigenciasFuturas };
        },
        /** Whether the CDP on screen differs from the one saved. */
        hayCambios() {
            const editables = (g) => [g.cdp.date, g.cdp.requestedBy, g.cdp.purpose, g.agreementNumber, g.agreementPurpose, g.futureYears];
            return this.blnPuedeGuardar && this.objCdp.number > 0 && huella(editables(this.enPantalla)) !== huella(editables(this.objGuardado));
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
            this.objAnulacion = objData.anulacion ?? null;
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

        async save() {
            const cdp = this.objCdp;
            if (!cdp.number || cdp.date === "" || cdp.requestedBy.trim() === "") {
                this.alerta("Faltan datos para completar el registro.");
                return;
            }
            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Seguro que quiere guardar la información?",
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
                this.alerta(objData.msg);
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
App.mount("#myapp");
