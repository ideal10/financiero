/**
 * Tesorería > Pago > Notas DB y CR Bancos: Crear, Buscar y Ver, que también
 * cambia y anula una nota. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Pagos/NotasBancariasController.php (ver
 * docs/es/tesoreria/notas-bancarias.md).
 *
 * Los rubros, el comprobante, los avisos y el total en letras los calcula el
 * servidor en `previsualizar`, con las mismas reglas con que guarda.
 */
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { ventanaCuentas } from "../cuentas_bancarias.js";
import { CREAR, documentoComun, montar, VER, ymd } from "../documento_comun.js";

const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const hoy = new Date();
/** El tipo de los gastos (los cobra el banco); los demás son ingresos. */
const GASTO = "G";

montar({
    mixins: [ventanaCuentas, documentoComun({
        urlBase: base_url + "/tesoreria/pagos/notas-bancarias/",
        parametro: "nota",
        articulo: "la nota bancaria",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "",
        plural: "notas bancarias",
        filtros: { cuenta: "", gasto: "" },
    })],
    data() {
        return {
            isEditable: false,
            /** Si se abrió un código para parametrizarlo: al volver se leen otra vez. */
            isParametrizando: false,
            arrCentros: [],
            /** Los del centro de costo y la fecha elegidos, con su cuenta contable. */
            arrGastos: [],

            strFecha: ymd(hoy),
            strConcepto: "",
            /** {document, bank_account, account, bank_name, charge, charge_type, charge_name, cost_center, cost_center_name, value}. */
            arrLineas: [],
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            // El movimiento que se escribe en el paso 2
            /** La posición del que se cambia; null al agregar uno. */
            intLinea: null,
            objCuenta: null,
            strDocumento: "",
            strCentro: "",
            strGasto: "",
            strValor: "",

            // Lo que respondió `previsualizar`
            arrComprobante: [],
            arrPresupuesto: [],
            arrSinRubro: [],
            arrRepetidas: [],
            strSinSaldo: "",
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            isRevisando: false,
            intRevision: 0,
            intEsperaRevision: null,
        };
    },
    computed: {
        lineasEnviadas() {
            return this.arrLineas.map((linea) => ({ centro_costo: linea.cost_center, documento: linea.document, cuenta_bancaria: linea.bank_account, cuenta: linea.account, gasto: linea.charge, valor: linea.value }));
        },
        /** Todo lo que se guarda y cambia los rubros o el comprobante. */
        huellaActual() {
            return huella([this.strFecha, this.strConcepto.trim(), this.lineasEnviadas]);
        },
        /** Si hay un movimiento a medio escribir en el paso 2: la cuenta, el documento y el centro se conservan entre uno y otro. */
        isLineaPendiente() {
            return this.intLinea !== null || this.strGasto !== "" || this.strValor !== "";
        },
        hayCambios() {
            if (this.objDocumento !== null) {
                return this.isEditable && (this.isLineaPendiente || this.huellaActual !== this.strOriginal);
            }
            return this.isLineaPendiente || this.objCuenta !== null || this.strDocumento.trim() !== "" || this.strConcepto.trim() !== "" || this.arrLineas.length > 0;
        },
        /** En Ver, sin cambios se muestran los rubros y el comprobante guardados. */
        isVistaPrevia() {
            return this.objDocumento === null || this.hayCambios;
        },
        total() {
            return suma(this.arrLineas, "value");
        },
        totalGastos() {
            return suma(this.arrLineas.filter(this.esGasto), "value");
        },
        totalIngresos() {
            return round2(this.total - this.totalGastos);
        },
        gruposGastos() {
            return [
                { nombre: "Lo cobra el banco (gastos)", gastos: this.arrGastos.filter((gasto) => gasto.type === GASTO) },
                { nombre: "Lo abona el banco (ingresos)", gastos: this.arrGastos.filter((gasto) => gasto.type !== GASTO) },
            ].filter((grupo) => grupo.gastos.length);
        },
        /** Los activos que no se pueden escoger en este centro de costo y fecha. */
        gastosSinCuenta() {
            return this.arrGastos.filter((gasto) => gasto.account === "");
        },
        textoSinCuenta() {
            const faltan = this.gastosSinCuenta;
            if (faltan.length === this.arrGastos.length) {
                return "Ningún gasto o ingreso tiene cuenta contable en este centro de costo para esa fecha.";
            }
            return faltan.length > 5
                ? `Hay ${faltan.length} que no se pueden escoger: no tienen cuenta contable en este centro de costo.`
                : `No se pueden escoger, porque no tienen cuenta contable en este centro de costo: ${faltan.map((gasto) => gasto.code + " " + gasto.name).join(", ")}.`;
        },
        /** `sin_rubro` trae "04 INTERESES". */
        codigosSinRubro() {
            return this.arrSinRubro.map((gasto) => gasto.split(" ")[0]);
        },
        rubrosAfectados() {
            return this.isVistaPrevia ? this.arrPresupuesto : this.objDocumento.budget;
        },
        hayIngresos() {
            const lineas = this.isVistaPrevia ? this.arrLineas : this.objDocumento.lines;
            return lineas.some((linea) => !this.esGasto(linea));
        },
        textoSinPresupuesto() {
            if (!this.isVistaPrevia) {
                return "La nota no registró sus ingresos en el presupuesto.";
            }
            return this.isRevisando ? "Calculando…" : "Los ingresos de la nota no tienen rubro.";
        },
        textoSinComprobante() {
            if (!this.arrLineas.length) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            return this.isRevisando ? "Calculando…" : "No se puede armar el comprobante: el motivo está en el resumen.";
        },
        /** Lo que hay que revisar, pero no impide guardar. */
        avisos() {
            const avisos = [];
            if (this.strSinSaldo !== "") {
                avisos.push(this.strSinSaldo);
            }
            if (this.arrRepetidas.length) {
                avisos.push(`Ya hay un movimiento igual (cuenta, documento, gasto o ingreso, y valor) con esta fecha en la nota ${this.arrRepetidas.join(", ")}. Revise que no la esté digitando dos veces.`);
            }
            if (this.arrSinRubro.length) {
                avisos.push(`No afecta el presupuesto porque no tiene rubro o fuente en Recursos › Notas Bancarias: ${this.arrSinRubro.join(", ")}.`);
            }
            return avisos;
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
                { nombre: "Al menos un movimiento", listo: this.arrLineas.length > 0 },
            ];
            if (this.strFecha !== "" && !this.isPeriodoAbierto) {
                lista.push({ nombre: "Fecha en un periodo que usted tenga abierto", listo: false });
            }
            if (this.strErrorRevision !== "") {
                lista.push({ nombre: "Corregir lo que dice el aviso", listo: false });
            }
            return lista;
        },
    },
    watch: {
        huellaActual() {
            if (Number(this.$refs.pageType.value) === VER && !this.isEditable) {
                return;
            }
            clearTimeout(this.intEsperaRevision);
            this.isRevisando = true;
            this.intEsperaRevision = setTimeout(() => this.revisar(), 350);
        },
        /** La cuenta contable de cada gasto depende del centro de costo y de la fecha. */
        strCentro() {
            this.cargarGastos();
        },
        strFecha() {
            this.cargarGastos();
        },
        objDocumento(nuevo) {
            if (this.isEditable) {
                this.llenarFormulario(nuevo);
            }
        },
    },
    mounted() {
        const pagina = Number(this.$refs.pageType.value);
        this.isEditable = this.$refs.editable?.value === "1";
        window.addEventListener("focus", this.alVolver);
        if (pagina === VER) {
            protegerSalida(() => this.hayCambios);
        }
        if (pagina === CREAR || this.isEditable) {
            this.cargarCatalogos();
        }
        if (pagina === CREAR) {
            this.revisar();
        }
    },
    unmounted() {
        window.removeEventListener("focus", this.alVolver);
    },
    methods: {
        enMiles,
        suma,

        esGasto(linea) {
            return linea.charge_type === GASTO;
        },

        /** Abre en otra pestaña el código (o la lista, si va vacío) en Recursos › Notas Bancarias. */
        parametrizar(codigo) {
            this.isParametrizando = true;
            window.open(base_url + "/tesoreria/recursos/notas-bancarias/" + (codigo === "" ? "buscar" : "ver/" + encodeURIComponent(codigo)), "_blank", "noopener");
        },

        alVolver() {
            if (!this.isParametrizando) {
                return;
            }
            this.isParametrizando = false;
            if (this.isVistaPrevia) {
                this.cargarGastos();
                this.revisar();
            }
        },

        // Los catálogos los carga mounted(), que sirve también a Ver.
        iniciarCrear() {},

        async cargarCatalogos() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCentros = objData.centros;
            this.arrCuentas = objData.cuentas;
            // Como en la pantalla anterior, abre con el primer centro de costo.
            this.strCentro = this.arrCentros[0]?.code ?? "";
        },

        async cargarGastos() {
            const fecha = this.strFecha;
            const centro = this.strCentro;
            if (fecha === "" || centro === "") {
                this.arrGastos = [];
                this.strGasto = "";
                return;
            }
            const objData = await this.post("gastos", { fecha, centro_costo: centro });
            // Una respuesta que llega tarde no reemplaza la de la última elección.
            if (fecha !== this.strFecha || centro !== this.strCentro) {
                return;
            }
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrGastos = objData.gastos;
            if (!this.arrGastos.some((gasto) => gasto.code === this.strGasto && gasto.account !== "")) {
                this.strGasto = "";
            }
        },

        llenarFormulario(documento) {
            this.strFecha = documento.date;
            this.strConcepto = documento.concept;
            this.arrLineas = documento.lines.map((linea) => ({ ...linea }));
            this.limpiarLinea();
            this.strOriginal = this.huellaActual;
        },

        // ---------- Los movimientos ----------

        elegirCuenta(cuenta) {
            if (!this.tieneNumero(cuenta)) {
                return;
            }
            this.objCuenta = cuenta;
            this.isModalCuentas = false;
            this.$nextTick(() => this.$refs.documento?.focus());
        },

        agregarLinea() {
            const valor = parseNumber(this.strValor);
            const gasto = this.arrGastos.find((item) => item.code === this.strGasto);
            const faltantes = [
                [this.objCuenta === null, "la cuenta bancaria"],
                [this.strDocumento.trim() === "", "el documento del banco"],
                [this.strCentro === "", "el centro de costo"],
                [gasto === undefined, "el gasto o ingreso bancario"],
                [!(valor > 0), "un valor mayor que cero"],
            ].filter(([isFalta]) => isFalta).map(([, nombre]) => nombre);
            if (faltantes.length) {
                this.alerta("Falta: " + faltantes.join(", ") + ".", "warning");
                return;
            }
            const linea = {
                document: this.strDocumento.trim(),
                bank_account: this.objCuenta.number,
                account: this.objCuenta.account,
                bank_name: this.objCuenta.holder_name,
                charge: gasto.code,
                charge_type: gasto.type,
                charge_name: gasto.name,
                cost_center: this.strCentro,
                cost_center_name: this.arrCentros.find((centro) => centro.code === this.strCentro)?.name ?? "",
                value: valor,
            };
            this.arrLineas.splice(this.intLinea ?? this.arrLineas.length, this.intLinea === null ? 0 : 1, linea);
            this.limpiarLinea();
            this.$nextTick(() => this.$refs.gasto?.focus());
        },

        /** Deja listo el paso 2 para otro; conserva la cuenta, el documento y el centro de costo, que suelen repetirse. */
        limpiarLinea() {
            this.intLinea = null;
            this.strGasto = "";
            this.strValor = "";
        },

        async editarLinea(index) {
            const linea = this.arrLineas[index];
            this.intLinea = index;
            this.objCuenta = this.arrCuentas.find((cuenta) => cuenta.number === linea.bank_account && cuenta.account === linea.account) ?? null;
            this.strDocumento = linea.document;
            this.strValor = formatNumber(linea.value);
            this.strCentro = this.arrCentros.some((centro) => centro.code === linea.cost_center) ? linea.cost_center : "";
            this.strGasto = "";
            await this.cargarGastos();
            if (this.intLinea === index && this.arrGastos.some((gasto) => gasto.code === linea.charge && gasto.account !== "")) {
                this.strGasto = linea.charge;
            }
        },

        quitarLinea(index) {
            this.arrLineas.splice(index, 1);
            if (this.intLinea === index) {
                this.limpiarLinea();
            } else if (this.intLinea !== null && this.intLinea > index) {
                this.intLinea--;
            }
        },

        textoCuenta(cuenta) {
            return [cuenta.number, cuenta.holder_name, cuenta.account_name, "cuenta contable " + cuenta.account].filter((parte) => parte).join(" · ");
        },

        // ---------- Lo que calcula el servidor ----------

        datos() {
            const datos = { fecha: this.strFecha, concepto: this.strConcepto.trim(), lineas: JSON.stringify(this.lineasEnviadas) };
            return this.objDocumento === null ? datos : { nota: this.objDocumento.number, ...datos };
        },

        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            const objData = fecha === "" ? { status: false, msg: "Escriba la fecha." } : await this.post("previsualizar", this.datos());
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.arrPresupuesto = objData.status ? objData.presupuesto : [];
            this.arrSinRubro = objData.status ? objData.sin_rubro : [];
            this.arrRepetidas = objData.status ? objData.repetidas : [];
            this.strSinSaldo = objData.status ? objData.sin_saldo : "";
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            if (objData.status) {
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
            }
        },

        // ---------- Guardar y anular ----------

        save() {
            if (this.isLineaPendiente) {
                this.alerta(this.intLinea === null ? "Tiene un movimiento sin agregar: agréguelo a la lista antes de guardar." : "Termine de cambiar el movimiento antes de guardar.", "warning");
                return;
            }
            // Mientras revisa, los avisos y los requisitos son de antes del último cambio.
            if (this.isRevisando) {
                this.alerta("Espere a que termine de revisar los cambios.", "warning");
                return;
            }
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datos(), this.avisos.join(" "));
                return;
            }
            this.actualizar();
        },

        async actualizar() {
            if (this.isLoading) {
                return;
            }
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (!this.hayCambios || faltantes.length > 0) {
                this.alerta(this.hayCambios ? "Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") + "." : "No hay cambios para guardar.", "warning");
                return;
            }
            const texto = ["Se vuelven a escribir su presupuesto y su comprobante contable.", ...this.avisos].join(" ");
            const result = await Swal.fire({ icon: "question", title: "¿Está seguro de guardar los cambios?", text: texto, showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("actualizar", this.datos());
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            await this.getDatos(this.objDocumento.number);
        },

        /** Pide la razón, que queda en la nota y en su PDF. */
        async anularNota() {
            if (!this.objDocumento || this.isLoading) {
                return;
            }
            const result = await Swal.fire({
                icon: "warning",
                title: `¿Está seguro de anular la nota bancaria ${this.objDocumento.number}?`,
                text: (this.hayCambios ? "Los cambios sin guardar se pierden. " : "") + "También se anula su comprobante contable y deja de contar en el presupuesto.",
                input: "textarea",
                inputLabel: "Razón de la anulación",
                inputAttributes: { maxlength: 200 },
                showCancelButton: true,
                confirmButtonText: "Sí, anular",
                cancelButtonText: "Cancelar",
                preConfirm: (razon) => {
                    if (String(razon ?? "").trim().length <= 10) {
                        Swal.showValidationMessage("Escriba la razón, con más de 10 caracteres.");
                        return false;
                    }
                    return razon;
                },
            });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { nota: this.objDocumento.number, razon: result.value });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            // Al anular cambian los botones y el formulario: se carga la página otra vez.
            permitirSalida();
            window.location.reload();
        },
    },
});
