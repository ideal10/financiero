/**
 * Contabilidad > Procesos > Conciliación bancaria. The data comes from
 * app/Http/Controllers/Contabilidad/Procesos/ConciliacionBancariaController.php, which computes
 * it through Modules\Contabilidad\ConciliacionBancaria like the legacy
 * cont-conciliacionNuevo.php. Opened with ?cod=&fec=&fec1= (as the Informe
 * Conciliación and choosing an account leave it) it reconciles right away.
 * The screen keeps the legacy rules on purpose (see
 * docs/es/tesoreria/conciliacion-bancaria.md).
 */
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { ventanaCuentas } from "../../Tesoreria/cuentas_bancarias.js";
const urlControlador = base_url + "/Contabilidad/Procesos/ConciliacionBancaria";
const urlPantalla = base_url + "/contabilidad/procesos/conciliacion-bancaria";

/** d/m/Y of a Y-m-d date. */
const fechaFormato = (fecha) => {
    if (!fecha) {
        return "";
    }
    const [anio, mes, dia] = fecha.split("-");
    return `${dia}/${mes}/${anio}`;
};

/** Y-m-d of a d/m/Y date. */
const fechaIso = (fecha) => {
    const [dia, mes, anio] = fecha.split("/");
    return `${anio}-${mes}-${dia}`;
};

const confirmar = (titulo, boton) => Swal.fire({
    title: titulo,
    text: "",
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: boton,
    cancelButtonText: "No, cancelar",
});

const app = {
    mixins: [ventanaCuentas],
    data() {
        return {
            isLoading: false,
            isModal2: false,
            isModal3: false,
            isExport: false,
            isFiltrosOcultos: false,
            /** The "select all" switches of the Sin Conciliar (1) and Conciliados (2) tabs. */
            isCheckAll: { 1: false, 2: true },
            tab: 1,
            /* The legacy defaults: the first day of the month as a UTC date, the last one of the month. */
            txtFechaInicial: new Date(new Date().setDate(1)).toISOString().split("T")[0],
            txtFechaFinal: new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0).toISOString().split("T")[0],
            objCuenta: { code: "", name: "" },
            arrData: [],
            txtSaldoExtracto: 0,
            txtDiferencia: 0,
            txtSaldoInicial: 0,
            txtSaldoFinal: 0,
            txtDebitoConciliado: 0,
            txtDebitoNoConciliado: 0,
            txtCreditoConciliado: 0,
            txtCreditoNoConciliado: 0,
            txtSaldoExtractoCalculo: 0,
            txtSaldoExtractoArchivo: "",
            txtSaldoExtractoRuta: "",
            objNota: { cuenta: "", tipo_comprobante: "", numero_comprobante: "", fecha: "", nombre_comprobante: "", tipo_nota: "" },
            notaNueva: { nota: "", valor: 0, fecha: "", movimiento: "" },
            arrNotas: [],
            pdfExtracto: "",
            arrExtractos: [],
            /** The closure covering the dates reconciled ({date_from, date_to, closed_by, closed_at}), null while open. */
            objCierre: null,
            /** Whether the dates on screen were reconciled (Conciliar answered). */
            isConciliado: false,
            /** Whether a switch moved since the reconciliation was read, so the screen differs from what is saved. */
            isModificado: false,
            /** The editable values as the last Conciliar or Guardar left them. */
            strGuardado: huella({ extracto: 0, marcas: [] }),
            /** The account the screen reconciled, to put it back when leaving it is cancelled. */
            objCuentaConciliada: { code: "", name: "" },
        };
    },
    computed: {
        /** The bank balance or a switch differs from what is saved; a closed reconciliation cannot change. */
        hayCambios() {
            return !this.objCierre && huella(this.editables()) !== this.strGuardado;
        },
        /** The Cerrar conciliación button: the period was reconciled, as saved, with no difference, and is still open. */
        puedeCerrar() {
            return this.isConciliado && !this.objCierre && this.isSinDiferencia;
        },
        /** The legacy tolerance: up to one peso over. */
        isSinDiferencia() {
            return this.txtDiferencia >= 0 && this.txtDiferencia <= 1;
        },
        /** The note above the filters: what to do next, in red when something is in the way. */
        objAviso() {
            if (!this.objCuentaConciliada.code) {
                return { isAlerta: false, texto: "Escoja las fechas y la cuenta, y pulse Conciliar." };
            }
            if (!this.isConciliado) {
                return { isAlerta: true, texto: "Cambió las fechas: los movimientos y saldos que ve son del periodo anterior. Pulse Conciliar para actualizarlos." };
            }
            if (this.objCierre) {
                return { isAlerta: false, texto: "Esta conciliación está cerrada: solo se puede consultar. Para cambiarla hay que reabrirla." };
            }
            if (!this.isSinDiferencia) {
                return { isAlerta: true, texto: `Hay una diferencia de ${this.formatNum(this.txtDiferencia)} con el extracto. Revise el saldo del extracto y marque los movimientos que aparecen en él.` };
            }
            return {
                isAlerta: false,
                texto: this.hayCambios ? "No hay diferencia con el extracto. Guarde los cambios y después cierre la conciliación." : "No hay diferencia con el extracto: ya puede cerrar la conciliación.",
            };
        },
    },
    watch: {
        /* Other dates have not been reconciled yet: Conciliar again before closing them. */
        txtFechaInicial() {
            this.isConciliado = false;
        },
        txtFechaFinal() {
            this.isConciliado = false;
        },
    },
    mounted() {
        protegerSalida(() => this.hayCambios);
        this.getData();
    },
    methods: {
        fechaFormato,

        /** The values the user can change before saving. */
        editables() {
            return { extracto: Number(this.txtSaldoExtracto) || 0, marcas: this.arrData.map((e) => !!e.is_checked) };
        },

        /**
         * The accounts of the picker; opened with ?cod=&fec=&fec1=, the
         * account's reconciliation. As on the legacy screen, an account that
         * is not in the picker stops there.
         */
        async getData() {
            const objData = await this.post("/getCuentas", {});
            this.arrCuentas = (objData?.data ?? []).map((cuenta) => ({ ...cuenta, account: cuenta.code, account_name: cuenta.name, number: cuenta.bank_account }));
            const params = new URLSearchParams(window.location.search);
            if (params.get("cod")) {
                this.txtFechaInicial = params.get("fec");
                this.txtFechaFinal = params.get("fec1");
                const cuenta = this.arrCuentas.find((e) => e.code == params.get("cod"));
                if (!cuenta) {
                    return;
                }
                this.objCuenta = { ...cuenta };
                this.generate();
            }
            this.getExtracto();
        },

        /** La cuenta digitada. */
        buscarCuenta() {
            const cuenta = this.arrCuentas.find((e) => e.code == this.objCuenta.code);
            this.objCuenta = cuenta ? { ...cuenta } : { code: "", name: "" };
            if (this.objCuenta.name != "") {
                this.cargarPagina();
            }
        },

        async save() {
            if (this.objCuenta.code == "") {
                Swal.fire("Atención!", "debe seleccionar la cuenta a conciliar.", "warning");
                return;
            }
            if (this.objCierre) {
                Swal.fire("Atención", "La conciliación de este periodo está cerrada; no se puede modificar.", "warning");
                return;
            }
            const result = await confirmar("¿Estás segur@ de guardar?", "Sí, guardar");
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("/guardar", {
                fecha_inicial: this.txtFechaInicial,
                fecha_final: this.txtFechaFinal,
                extracto_calculado: this.txtSaldoExtractoCalculo,
                extracto_banco: this.txtSaldoExtracto,
                diferencia: parseFloat(this.txtDiferencia).toFixed(2),
                cuenta: this.objCuenta.code,
                filas: JSON.stringify(this.arrData),
            }, "Error al guardar los datos");
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            const fechaFinal = fechaFormato(this.txtFechaFinal);
            this.arrData.forEach((e) => {
                e.reconciliation_date = e.is_checked ? fechaFinal : "";
            });
            this.strGuardado = huella(this.editables());
            Swal.fire("Guardado", objData.msg, "success");
            await this.getData();
        },

        /**
         * The PDF or the Excel of what the screen shows, as the legacy screen
         * sent it; "Exportar conciliados" picks the vouchers they list and
         * Excel Todos (todos) adds the reconciled ones.
         */
        exportar(tipo, todos = false) {
            if (this.objCuenta.code == "") {
                Swal.fire("Atención!", "debe seleccionar la cuenta a conciliar.", "warning");
                return;
            }
            const datos = {
                fecha_inicial: this.txtFechaInicial,
                fecha_final: this.txtFechaFinal,
                cuenta: this.objCuenta.code,
                nombre: this.objCuenta.name,
                extracto_banco: this.txtSaldoExtracto,
                saldo_inicial: this.txtSaldoInicial,
                saldo_final: this.txtSaldoFinal,
                debito_noconciliado: this.txtDebitoNoConciliado,
                credito_noconciliado: this.txtCreditoNoConciliado,
                debito_conciliado: this.txtDebitoConciliado,
                credito_conciliado: this.txtCreditoConciliado,
                extracto_calculado: this.txtSaldoExtractoCalculo,
                diferencia: parseFloat(this.txtDiferencia).toFixed(2),
                conciliados: this.isExport ? "1" : "0",
                todos: todos ? "1" : "0",
                filas: JSON.stringify(this.arrData),
            };
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlControlador + "/" + (tipo === "pdf" ? "pdf" : "excel");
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

        async generate() {
            if (this.objCuenta.code == "") {
                Swal.fire("Atención", "Debe seleccionar la cuenta que quiere conciliar.", "warning");
                return;
            }
            if (!(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("/getConciliacion", {
                fecha_inicial: this.txtFechaInicial,
                fecha_final: this.txtFechaFinal,
                cuenta: this.objCuenta.code,
            });
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            const datos = objData.data;
            this.objCierre = datos.closure;
            this.isConciliado = true;
            this.isModificado = false;
            this.txtDiferencia = parseFloat(datos.difference).toFixed(2);
            this.txtSaldoExtracto = datos.statement_balance;
            this.txtSaldoInicial = datos.opening_balance;
            this.txtSaldoFinal = datos.closing_balance;
            this.txtCreditoConciliado = datos.reconciled_credit;
            this.txtCreditoNoConciliado = datos.pending_credit;
            this.txtDebitoConciliado = datos.reconciled_debit;
            this.txtDebitoNoConciliado = datos.pending_debit;
            this.txtSaldoExtractoCalculo = datos.calculated_statement_balance;
            this.arrData = datos.entries.map((e) => ({
                ...e,
                concept: e.concept.toLowerCase(),
                voucher_type_name: e.voucher_type_name.toLowerCase(),
                third_party_name: e.third_party_name.toLowerCase(),
            }));
            this.objCuentaConciliada = { ...this.objCuenta };
            this.strGuardado = huella(this.editables());
        },

        /** The account's ledger for the screen's dates (the legacy link, which forwards to Auxiliar por cuenta). */
        auxiliar() {
            if (this.objCuenta.code == "") {
                Swal.fire("Atención", "Debe seleccionar la cuenta que quiere conciliar.", "warning");
                return;
            }
            window.open(base_url + "/contabilidad/reportes/auxiliar-cuenta?cod=" + this.objCuenta.code + "&fec=" + fechaFormato(this.txtFechaInicial) + "&fec1=" + fechaFormato(this.txtFechaFinal));
        },

        /**
         * Closes the reconciliation of the dates on screen as it is saved;
         * the server checks again that it has no difference and logs it.
         */
        async cerrarConciliacion() {
            if (this.isModificado) {
                Swal.fire("Atención", "Guarde los cambios de la conciliación antes de cerrarla.", "warning");
                return;
            }
            const result = await confirmar("¿Estás segur@ de cerrar la conciliación? Después no se podrá modificar.", "Sí, cerrar");
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("/cerrar", {
                fecha_inicial: this.txtFechaInicial,
                fecha_final: this.txtFechaFinal,
                cuenta: this.objCuenta.code,
            }, "Error al cerrar la conciliación");
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            this.objCierre = objData.data;
            Swal.fire("Cerrada", objData.msg, "success");
        },

        /**
         * Opens the closure shown again, with the reason the audit log keeps,
         * and reconciles again so the switches come back.
         */
        async reabrirConciliacion() {
            const result = await Swal.fire({
                title: "¿Estás segur@ de reabrir la conciliación?",
                input: "textarea",
                inputLabel: "Motivo",
                inputPlaceholder: "Escriba por qué se reabre",
                inputValidator: (valor) => (valor.trim() === "" ? "Escriba el motivo para reabrir la conciliación." : undefined),
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, reabrir",
                cancelButtonText: "No, cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("/reabrir", {
                fecha_inicial: this.objCierre.date_from,
                fecha_final: this.objCierre.date_to,
                cuenta: this.objCuenta.code,
                motivo: result.value,
            }, "Error al reabrir la conciliación");
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            Swal.fire("Reabierta", objData.msg, "success");
            await this.generate();
        },

        changeStatus(index) {
            const fila = this.arrData[index];
            this.isModificado = true;
            fila.is_checked = !fila.is_checked;
            if (fila.is_checked) {
                this.txtCreditoNoConciliado -= fila.credit;
                this.txtCreditoConciliado += fila.credit;
                this.txtDebitoNoConciliado -= fila.debit;
                this.txtDebitoConciliado += fila.debit;
            } else {
                this.txtCreditoNoConciliado += fila.credit;
                this.txtCreditoConciliado -= fila.credit;
                this.txtDebitoNoConciliado += fila.debit;
                this.txtDebitoConciliado -= fila.debit;
            }
            this.txtSaldoExtractoCalculo = this.txtSaldoFinal + this.txtCreditoNoConciliado - this.txtDebitoNoConciliado;
            this.changeDiferencia();
        },

        /**
         * The tab's "select all" switch: as on the legacy screen it checks or
         * unchecks every voucher of the tab, those without a switch included,
         * and adds the totals up again.
         */
        changeAll(tab) {
            this.txtCreditoNoConciliado = 0;
            this.txtCreditoConciliado = 0;
            this.txtDebitoNoConciliado = 0;
            this.txtDebitoConciliado = 0;
            this.txtDiferencia = 0;
            this.isModificado = true;
            this.arrData.forEach((e) => {
                if (e.in_reconciled_tab === (tab === 2)) {
                    e.is_checked = this.isCheckAll[tab];
                }
                if (e.is_checked) {
                    this.txtCreditoConciliado += e.credit;
                    this.txtDebitoConciliado += e.debit;
                } else {
                    this.txtCreditoNoConciliado += e.credit;
                    this.txtDebitoNoConciliado += e.debit;
                }
            });
            this.txtSaldoExtractoCalculo = this.txtSaldoFinal + this.txtCreditoNoConciliado - this.txtDebitoNoConciliado;
            this.changeDiferencia();
        },

        changeDiferencia() {
            this.txtDiferencia = parseFloat((this.txtSaldoExtracto - this.txtSaldoExtractoCalculo).toFixed(2));
        },

        elegirCuenta(cuenta) {
            this.objCuenta = { ...cuenta };
            this.isModalCuentas = false;
            this.cargarPagina();
        },

        formatNum(valor) {
            return new Intl.NumberFormat("en-US", { style: "currency", currency: "USD" }).format(valor);
        },

        /** The voucher of the row in the voucher screen (contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{número}), in another tab, as the account ledger opens it. */
        abrirComprobante(fila) {
            const ruta = [fila.voucher_category, fila.voucher_type_code, fila.voucher_number].map(encodeURIComponent).join("/");
            window.open(base_url + "/contabilidad/procesos/comprobantes/buscar/" + ruta);
        },

        /** The notes of a voucher ('D', its date d/m/Y) or the general ones ('G', the start date). */
        async abrirRegistro(tipoNota, tipoComprobante = "", fecha = "", nombreComprobante = "", numeroComprobante = "") {
            this.objNota = {
                cuenta: this.objCuenta.code,
                tipo_comprobante: tipoComprobante,
                numero_comprobante: numeroComprobante,
                fecha,
                nombre_comprobante: nombreComprobante,
                tipo_nota: tipoNota,
            };
            this.notaNueva.fecha = tipoNota == "G" ? fecha : fechaIso(fecha);
            this.isLoading = true;
            const objData = await this.post("/getNotas", this.objNota);
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            this.arrNotas = objData.data;
            this.isModal2 = true;
        },

        async guardarNotas() {
            const result = await confirmar("¿Estás segur@ de guardar la nota?", "Sí, guardar");
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("/guardarNota", {
                ...this.objNota,
                movimiento: this.notaNueva.movimiento,
                nota: this.notaNueva.nota,
                valor: this.notaNueva.valor,
                fecha_nota: this.notaNueva.fecha,
            });
            this.isLoading = false;
            this.despuesDeNota(objData, "Guardado");
        },

        async eliminarNotas(id) {
            const result = await confirmar("¿Estás segur@ de eliminar la nota?", "Sí, Eliminar");
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("/eliminarNota", { id });
            this.isLoading = false;
            this.despuesDeNota(objData, "Eliminado");
        },

        despuesDeNota(objData, titulo) {
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            Swal.fire(titulo, objData.msg, "success");
            this.limpiarNotas();
            const nota = this.objNota;
            this.abrirRegistro(nota.tipo_nota, nota.tipo_comprobante, nota.fecha, nota.nombre_comprobante, nota.numero_comprobante);
        },

        cerrarNotas() {
            this.objNota = { cuenta: "", tipo_comprobante: "", numero_comprobante: "", fecha: "", nombre_comprobante: "", tipo_nota: "" };
            this.limpiarNotas();
            this.isModal2 = false;
        },

        limpiarNotas() {
            this.notaNueva.movimiento = "";
            this.notaNueva.nota = "";
            this.notaNueva.valor = 0;
            this.notaNueva.fecha = this.objNota.tipo_nota == "G" ? this.objNota.fecha : fechaIso(this.objNota.fecha);
        },

        async getExtracto() {
            this.isLoading = true;
            const objData = await this.post("/getExtractos", {
                fecha_inicial: this.txtFechaInicial,
                fecha_final: this.txtFechaFinal,
                cuenta: this.objCuenta.code,
            });
            this.isLoading = false;
            this.txtSaldoExtractoArchivo = objData?.archivo ?? "";
            this.txtSaldoExtractoRuta = objData?.ruta ?? "";
            this.arrExtractos = objData?.data ?? [];
        },

        descargarExtracto(ruta = "") {
            if (ruta != "") {
                window.open(ruta, "_blank");
            } else if (this.txtSaldoExtractoRuta) {
                window.open(this.txtSaldoExtractoRuta, "_blank");
            } else {
                Swal.fire("Error", "No hay archivo para descargar", "error");
            }
        },

        cerrarExtracto() {
            this.pdfExtracto = "";
            this.isModal3 = false;
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = "";
            }
        },

        async eliminarExtracto(id) {
            const result = await confirmar("¿Estás segur@ de eliminar el extracto?", "Sí, Eliminar");
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("/eliminarExtracto", { id });
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            Swal.fire("Eliminado", objData.msg, "success");
            await this.getExtracto();
        },

        guardarExtracto() {
            if (this.pdfExtracto == "") {
                Swal.fire("Error", "Error seleccionar un archivo primero", "error");
                return;
            }
            this.saveExtracto();
        },

        /** As on the legacy screen, a refused upload leaves the loading screen on. */
        async saveExtracto() {
            this.isLoading = true;
            const objData = await this.post("/guardarExtracto", {
                fecha_inicial: this.txtFechaInicial,
                fecha_final: this.txtFechaFinal,
                cuenta: this.objCuenta.code,
                saldo: this.txtSaldoExtracto,
                pdf_extracto: this.pdfExtracto,
                saldo_calculado: this.txtSaldoExtractoCalculo,
                diferencia: this.txtDiferencia,
            });
            if (objData?.status) {
                Swal.fire("Guardado", objData.msg, "success");
                this.isLoading = false;
                await this.getExtracto();
            } else if (objData) {
                Swal.fire("Error", objData.msg, "error");
            }
        },

        async cargarPagina() {
            if (!(await confirmarDescartar(this.hayCambios))) {
                this.objCuenta = { ...this.objCuentaConciliada };
                return;
            }
            permitirSalida();
            const params = new URLSearchParams({ cod: this.objCuenta.code, fec: this.txtFechaInicial, fec1: this.txtFechaFinal });
            window.location.href = urlPantalla + "?" + params.toString();
        },

        async post(ruta, datos, mensajeError = "No se pudo completar la consulta.") {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor));
            try {
                const response = await fetch(urlControlador + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                this.isLoading = false;
                Swal.fire("Error", mensajeError, "error");
                return null;
            }
        },
    },
};

const App = Vue.createApp(app);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
