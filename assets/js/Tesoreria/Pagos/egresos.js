/**
 * Tesorería > Pago > Egresos: Crear (toda la obligación o una parte), Buscar y
 * Ver, que también cambia la fecha y el concepto, anula y reversa. Los datos
 * vienen de app/Http/Controllers/Tesoreria/Pagos/EgresosController.php (ver
 * docs/es/tesoreria/egresos.md).
 *
 * Las retenciones de cada parte, el neto y el comprobante los calcula el
 * servidor en `previsualizar`, con las mismas reglas con que guarda.
 */
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { pasosFormulario } from "../../utils/pasos_formulario.js";
import { ventanaCuentas } from "../cuentas_bancarias.js";
import { documentoComun, montar, VER, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/pagos/egresos/";
const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const hoy = new Date();
const sinCalculo = () => ({ retenido: 0, neto: 0, queda: 0 });
/** Lo que se espera a que termine de escribir. */
const ESPERA_ESCRIBIR = 300;
const REVISAR = 4;
const FORMAS = { transferencia: "Transferencia", cheque: "Cheque", caja: "Efectivo" };

montar({
    mixins: [
        documentoComun({
            urlBase,
            parametro: "egreso",
            articulo: "el egreso",
            plural: "egresos",
            desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
            alAnular: "",
            filtros: { orden: "", documento: "", forma: "", cuenta: "" },
            sinFechas: ["orden", "documento"],
        }),
        pasosFormulario([
            { nombre: "Obligación", ayuda: "Elija la obligación: trae el beneficiario, el concepto y el saldo por pagar." },
            { nombre: "Valor", ayuda: "Pague todo el saldo o escriba cuánto paga de cada rubro." },
            { nombre: "Forma de pago", ayuda: "Diga de dónde sale el dinero y el número del cheque o de la transferencia." },
            { nombre: "Revisar y guardar", ayuda: "Revise los datos, los avisos y el comprobante antes de guardar." },
        ]),
        ventanaCuentas,
    ],
    data() {
        return {
            // Crear, y en Ver la fecha y el concepto
            strFecha: ymd(hoy),
            strConcepto: "",
            objOrden: null,
            isParte: false,
            /** Los rubros de la obligación, con `valor`: lo que se paga de cada uno. */
            arrRubros: [],
            strRepartir: "",
            strTipoPago: "",
            objCuenta: null,
            strDocumento: "",
            strChequeSugerido: "",
            strMedio: "",
            arrMedios: [],
            objCaja: { account: "", name: "" },

            isModalOrdenes: false,
            strBuscarOrden: "",
            arrOrdenes: [],
            intLimiteOrdenes: 0,
            isBuscandoOrdenes: false,
            intBusquedaOrdenes: 0,
            intEsperaOrdenes: null,

            // Lo que respondió `previsualizar`
            objCalculo: sinCalculo(),
            /** Lo retenido y el neto de cada rubro, por id. */
            objNetos: {},
            arrRetenciones: [],
            arrComprobante: [],
            arrAvisos: [],
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            isRevisando: false,
            intRevision: 0,
            intEsperaRevision: null,
            isVistaPrevia: true,

            // Ver
            isEditable: false,
            strOriginal: "",
            /** "anular", "reversar" o vacío si la ventana está cerrada. */
            strDeshacer: "",
            strFechaReversion: "",
            strMotivo: "",
            isChequeLibre: false,
        };
    },
    computed: {
        isConBanco() {
            return ["cheque", "transferencia"].includes(this.strTipoPago);
        },
        /** Lo que se paga, sin descontar retenciones. */
        total() {
            if (this.objOrden === null) {
                return 0;
            }
            return this.isParte ? round2(this.arrRubros.reduce((total, rubro) => total + parseNumber(rubro.valor), 0)) : this.objOrden.balance;
        },
        saldoFinal() {
            return round2((this.objOrden?.balance ?? 0) - this.total);
        },
        strFormaPago() {
            if (this.strTipoPago === "medio") {
                return this.arrMedios.find((medio) => medio.id === this.strMedio)?.name ?? "";
            }
            return [FORMAS[this.strTipoPago], this.isConBanco ? this.strDocumento : ""].filter((parte) => parte).join(" ");
        },
        /** Todo lo que se guarda. */
        formulario() {
            return {
                fecha: this.strFecha,
                orden: this.objOrden?.number ?? "",
                concepto: this.strConcepto.trim(),
                saldo: this.objOrden?.balance ?? "",
                rubros: this.isParte ? JSON.stringify(this.arrRubros.filter((rubro) => parseNumber(rubro.valor) > 0).map((rubro) => ({ linea: rubro.id, valor: parseNumber(rubro.valor) }))) : "",
                tipo_pago: this.strTipoPago,
                cuenta_bancaria: this.isConBanco ? this.objCuenta?.number ?? "" : "",
                documento: this.isConBanco ? this.strDocumento.trim() : "",
                medio: this.strTipoPago === "medio" ? this.strMedio : "",
            };
        },
        /** Lo que cambia el cálculo: el concepto solo hace falta al llegar a revisar. */
        huellaCalculo() {
            return huella({ ...this.formulario, concepto: "" });
        },
        huellaEdicion() {
            return huella([this.strFecha, this.strConcepto.trim()]);
        },
        hayCambios() {
            return this.objDocumento === null ? this.objOrden !== null : this.isEditable && this.huellaEdicion !== this.strOriginal;
        },
        isReversion() {
            return this.strDeshacer === "reversar";
        },
        /** En Ver la fecha se queda en su año y no puede ser anterior a la obligación. */
        strFechaMinima() {
            const enero = this.objDocumento.date.slice(0, 4) + "-01-01";
            return this.objDocumento.order_date > enero ? this.objDocumento.order_date : enero;
        },
        textoSinComprobante() {
            return this.isRevisando ? "Calculando…" : "No se puede armar el comprobante: el motivo está en el aviso.";
        },
        /** El motivo del servidor. Si es algo de un paso al que aún no llega, se le dice allá. */
        strErrorVisible() {
            const esDeAdelante = this.requisitos.some((requisito) => !requisito.listo && requisito.paso > this.intPaso && requisito.paso < REVISAR);
            return this.objOrden === null || esDeAdelante ? "" : this.strErrorRevision;
        },
        resumenes() {
            return [
                this.objOrden ? `${this.objOrden.number} · ${this.objOrden.third_party_name || this.objOrden.third_party}` : "A quién y por qué",
                this.objOrden && this.total > 0 ? (this.isParte ? "Parte: $" : "Todo: $") + formatNumber(this.total) : "Todo o una parte",
                this.strFormaPago || "Banco, caja o medio",
                "Comprobante contable",
            ];
        },
        /** Lo que hace falta para guardar, con el paso en que se corrige; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { paso: 1, nombre: "obligación", listo: this.objOrden !== null },
                { paso: 1, nombre: "fecha", listo: this.strFecha !== "" },
            ];
            // Sin obligación no se ven los demás campos.
            if (this.objOrden === null) {
                return lista;
            }
            lista.push(
                { paso: 1, nombre: "concepto", listo: this.strConcepto.trim() !== "" },
                { paso: 2, nombre: "valor de al menos un rubro", listo: this.total > 0 },
            );
            if (this.objOrden.paid_through_medium) {
                lista.push({ paso: 3, nombre: "medio de pago", listo: this.strMedio !== "" });
            } else {
                lista.push({ paso: 3, nombre: "forma de pago", listo: this.strTipoPago !== "" });
            }
            if (this.isConBanco) {
                lista.push(
                    { paso: 3, nombre: "cuenta bancaria", listo: this.objCuenta !== null },
                    { paso: 3, nombre: this.strTipoPago === "cheque" ? "número del cheque" : "número de la transferencia", listo: this.strDocumento.trim() !== "" },
                );
            }
            const pendientes = [
                [1, "una fecha en un periodo que usted tenga abierto", this.strFecha !== "" && !this.isPeriodoAbierto],
                [1, "una fecha que no sea anterior a la obligación", this.strFecha !== "" && this.strFecha < this.objOrden.date],
                [2, "no pasar del saldo de cada rubro", this.isParte && this.arrRubros.some((rubro) => this.excedeSaldo(rubro))],
                [REVISAR, "corregir lo que dice el aviso", this.strErrorRevision !== ""],
            ];
            return [...lista, ...pendientes.filter(([, , falta]) => falta).map(([paso, nombre]) => ({ paso, nombre, listo: false }))];
        },
    },
    watch: {
        huellaCalculo() {
            if (this.objDocumento !== null || this.objOrden === null) {
                return;
            }
            clearTimeout(this.intEsperaRevision);
            this.isRevisando = true;
            this.intEsperaRevision = setTimeout(() => this.revisar(), ESPERA_ESCRIBIR);
        },
        /** Al pasar a "Una parte" se parte de cero, para que nadie pague todo sin querer. */
        isParte() {
            this.strRepartir = "";
            this.arrRubros.forEach((rubro) => {
                rubro.valor = "";
            });
        },
    },
    mounted() {
        this.isEditable = this.$refs.editable?.value === "1";
        if (Number(this.$refs.pageType.value) === VER) {
            protegerSalida(() => this.hayCambios);
        }
    },
    methods: {
        enMiles,
        suma,

        // ---------- Crear ----------

        async iniciarCrear() {
            const orden = new URLSearchParams(window.location.search).get("orden") ?? "";
            if (/^\d+$/.test(orden)) {
                this.elegirOrden(orden);
            }
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrMedios = objData.medios;
            this.objCaja = objData.caja;
        },

        abrirOrdenes() {
            this.isModalOrdenes = true;
            this.strBuscarOrden = "";
            this.arrOrdenes = [];
            this.getOrdenes();
            this.$nextTick(() => this.$refs.textoOrden?.focus());
        },

        escribirOrden() {
            clearTimeout(this.intEsperaOrdenes);
            this.intEsperaOrdenes = setTimeout(() => this.getOrdenes(), ESPERA_ESCRIBIR);
        },

        async getOrdenes() {
            clearTimeout(this.intEsperaOrdenes);
            const busqueda = ++this.intBusquedaOrdenes;
            this.isBuscandoOrdenes = true;
            const objData = await this.post("ordenes", { texto: this.strBuscarOrden });
            // Una respuesta que llega tarde no reemplaza la de la última búsqueda.
            if (busqueda !== this.intBusquedaOrdenes) {
                return;
            }
            this.isBuscandoOrdenes = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrOrdenes = objData.data;
            this.intLimiteOrdenes = objData.limite;
        },

        async elegirOrden(numero) {
            this.isLoading = true;
            const objData = await this.post("orden", { orden: numero });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg, "warning");
                return;
            }
            const orden = objData.orden;
            this.isModalOrdenes = false;
            this.arrRubros = orden.lines.map((rubro) => ({ ...rubro, valor: "" }));
            this.isParte = false;
            this.strRepartir = "";
            this.strConcepto = orden.concept.slice(0, 300);
            // Las cuentas que pueden pagar dependen de las fuentes de la obligación.
            this.elegirForma(orden.paid_through_medium ? "medio" : "");
            this.strMedio = "";
            this.objCalculo = sinCalculo();
            this.objNetos = {};
            this.objOrden = orden;
            this.intPasoMaximo = 1;
            this.isFaltaVisible = false;
        },

        excedeSaldo(rubro) {
            return round2(parseNumber(rubro.valor) - rubro.balance) > 0;
        },

        /** Reparte el valor según el saldo de cada rubro; el último con saldo lleva los centavos que sobren. */
        repartir() {
            const valor = parseNumber(this.strRepartir);
            if (!(valor > 0) || valor > this.objOrden.balance) {
                this.alerta(valor > 0 ? `La obligación solo tiene $${formatNumber(this.objOrden.balance)} por pagar.` : "Escriba el valor que va a repartir.", "warning");
                return;
            }
            let falta = valor;
            let saldo = this.objOrden.balance;
            this.arrRubros.forEach((rubro) => {
                const parte = saldo > 0 ? Math.min(rubro.balance, round2((falta * rubro.balance) / saldo)) : 0;
                saldo = round2(saldo - rubro.balance);
                falta = round2(falta - parte);
                rubro.valor = parte > 0 ? formatNumber(parte) : "";
            });
        },

        elegirForma(forma) {
            if (forma !== this.strTipoPago) {
                this.strTipoPago = forma;
                this.arrCuentas = [];
            }
            this.objCuenta = null;
            this.strDocumento = "";
            this.strChequeSugerido = "";
        },

        async abrirCuentas() {
            this.arrCuentas = [];
            this.mostrarCuentas();
            this.isLoading = true;
            const objData = await this.post("cuentas", { tipo_pago: this.strTipoPago, orden: this.objOrden.number });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCuentas = objData.cuentas;
        },

        /** Con cheque propone el primero sin usar de la cuenta. */
        async elegirCuenta(cuenta) {
            if (!this.tieneNumero(cuenta)) {
                return;
            }
            this.objCuenta = cuenta;
            this.isModalCuentas = false;
            if (this.strTipoPago === "cheque") {
                const objData = await this.post("cheque", { cuenta_bancaria: cuenta.number });
                this.strChequeSugerido = objData.status ? objData.cheque : "";
                this.strDocumento = this.strChequeSugerido;
            }
        },

        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            const pideValor = this.total <= 0;
            this.isRevisando = true;
            const objData = pideValor ? { status: false, msg: "" } : await this.post("previsualizar", this.formulario);
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.arrRetenciones = objData.status ? objData.retenciones : [];
            this.arrAvisos = objData.status ? objData.avisos : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            this.objCalculo = objData.status ? { retenido: objData.retenido, neto: objData.neto, queda: objData.queda } : { ...sinCalculo(), queda: this.saldoFinal };
            this.objNetos = objData.status ? Object.fromEntries(objData.rubros.map((rubro) => [rubro.id, rubro])) : {};
            if (objData.status) {
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
            }
        },

        /** En Crear, desde cualquier paso, primero lleva a lo que falta o a revisar. */
        async save() {
            if (this.objDocumento !== null) {
                this.actualizar();
                return;
            }
            if (!this.isUltimoPaso) {
                this.irPaso(REVISAR);
                return;
            }
            // Mientras revisa, los avisos y los valores son de antes del último cambio.
            if (this.isRevisando) {
                this.alerta("Espere a que termine de revisar los cambios.", "warning");
                return;
            }
            const texto = `Se pagan $${formatNumber(this.objCalculo.neto)} de la obligación ${this.objOrden.number}` + (this.objCalculo.queda > 0 ? ` y quedan $${formatNumber(this.objCalculo.queda)} por pagar.` : ", que queda pagada.");
            await this.guardarDocumento(this.formulario, [texto, ...this.arrAvisos].join(" "));
        },

        // ---------- Ver ----------

        alCargarDocumento({ documento }) {
            this.strFecha = documento.date;
            this.strConcepto = documento.concept;
            this.strOriginal = this.huellaEdicion;
        },

        async actualizar() {
            if (this.isLoading) {
                return;
            }
            if (!this.hayCambios || this.strFecha === "" || this.strConcepto.trim() === "") {
                this.alerta(this.hayCambios ? "Escriba la fecha y el concepto." : "No hay cambios para guardar.", "warning");
                return;
            }
            const result = await Swal.fire({ icon: "question", title: "¿Está seguro de guardar los cambios?", text: "También cambian en el comprobante contable.", showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("actualizar", { egreso: this.objDocumento.number, fecha: this.strFecha, concepto: this.strConcepto });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            await this.getDatos(this.objDocumento.number);
        },

        abrirDeshacer(accion) {
            if (this.objDocumento === null) {
                return;
            }
            this.strFechaReversion = ymd(hoy) < this.objDocumento.date ? this.objDocumento.date : ymd(hoy);
            this.strMotivo = "";
            this.isChequeLibre = false;
            this.strDeshacer = accion;
        },

        async deshacer() {
            if (this.isLoading) {
                return;
            }
            if (this.isReversion && (this.strFechaReversion === "" || this.strFechaReversion < this.objDocumento.date)) {
                this.alerta("La fecha de la reversión no puede ser anterior a la del egreso.", "warning");
                return;
            }
            if (this.isReversion && this.strMotivo.trim().length <= 12) {
                this.alerta("Escriba el motivo de la reversión, en más de 12 letras.", "warning");
                return;
            }
            this.isLoading = true;
            const objData = await this.post(this.strDeshacer, {
                egreso: this.objDocumento.number,
                fecha: this.strFechaReversion,
                descripcion: this.strMotivo,
                cheque_libre: this.isChequeLibre ? "1" : "",
            });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.strDeshacer = "";
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            // Cambian los botones y lo que se puede editar: se carga la página otra vez.
            permitirSalida();
            window.location.reload();
        },
    },
});
