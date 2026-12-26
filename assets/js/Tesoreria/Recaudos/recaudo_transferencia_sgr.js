/**
 * Tesorería > Recaudo transferencia SGR: Crear, Buscar y Ver. Los datos vienen
 * de app/Http/Controllers/Tesoreria/Recaudos/RecaudoTransferenciaSgrController.php
 * (ver docs/es/tesoreria/recaudo-transferencia-sgr.md).
 *
 * El comprobante, los avisos y el total en letras los calcula el servidor en
 * `previsualizar`, con las mismas reglas con que guarda.
 */
import { enMiles, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida } from "../../utils/cambios_sin_guardar.js";
import { CREAR, documentoComun, montar, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/recaudos/transferencia-sgr/";
const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const hoy = new Date();

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "recaudo",
        articulo: "el recaudo",
        plural: "recaudos",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "También se anulan sus retenciones y su comprobante contable, si lo tiene.",
        filtros: { destino: "", cuenta: "" },
    })],
    data() {
        return {
            arrCentros: [],
            arrCuentas: [],
            arrFuentes: [],
            /** Las retenciones del destino; `issue` dice por qué no se puede contabilizar. */
            arrOpciones: [],
            strVigencia: "",

            objTercero: null,
            objCuenta: null,
            strFecha: ymd(hoy),
            strConcepto: "",
            strDestino: "",
            strCentro: "",
            strFuente: "",
            strValorIngreso: "",
            strRetencion: "",
            strValorRetencion: "",
            arrIngresos: [],
            arrRetenciones: [],

            // Lo que respondió `previsualizar`
            arrComprobante: [],
            strErrorRevision: "",
            strErrorFecha: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            isRevisando: false,
            intRevision: 0,
            intEsperaRevision: null,

            isModalCuentas: false,
            strBuscarCuenta: "",
            urlTerceros: urlBase + "terceros",
        };
    },
    computed: {
        /** La fecha y el centro de costo que vienen puestos no cuentan: no son trabajo que se pierda. */
        hayCambios() {
            return [this.strConcepto.trim(), this.strDestino, this.strFuente, this.strValorIngreso, this.strRetencion, this.strValorRetencion].some((valor) => valor !== "")
                || this.objTercero !== null || this.objCuenta !== null || this.arrIngresos.length > 0 || this.arrRetenciones.length > 0;
        },
        total() {
            return suma(this.arrIngresos, "value");
        },
        totalRetenciones() {
            return suma(this.arrRetenciones, "value");
        },
        diferencia() {
            return round2(this.total - this.totalRetenciones);
        },
        objRetencion() {
            return this.arrOpciones.find((retencion) => retencion.id === this.strRetencion) ?? null;
        },
        cuentasFiltradas() {
            const texto = sinTildes(this.strBuscarCuenta.trim());
            return this.arrCuentas.filter((cuenta) => sinTildes([cuenta.number, cuenta.holder, cuenta.holder_name, cuenta.account, cuenta.account_name].join(" ")).includes(texto));
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Contribuyente", listo: this.objTercero !== null },
                { nombre: "Cuenta bancaria", listo: this.objCuenta !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" && this.strErrorFecha === "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
                { nombre: "Destino", listo: this.strDestino !== "" },
                { nombre: "Centro de costo", listo: this.strCentro !== "" },
                { nombre: "Al menos un ingreso", listo: this.arrIngresos.length > 0 },
            ];
            if (this.strDestino === "M") {
                // Como la página vieja, se comparan sin decimales.
                lista.push({ nombre: "Retenciones por el mismo valor del recaudo", listo: this.arrRetenciones.length > 0 && Math.trunc(this.total) === Math.trunc(this.totalRetenciones) });
            }
            if (this.strFecha !== "" && !this.isPeriodoAbierto) {
                lista.push({ nombre: "Fecha en un periodo que usted tenga abierto", listo: false });
            }
            if (this.strErrorRevision !== "") {
                lista.push({ nombre: "Corregir lo que dice el aviso", listo: false });
            }
            return lista;
        },
        /** El comprobante solo lleva las retenciones: lo demás del recaudo no queda en la contabilidad. */
        strAvisoContable() {
            if (!this.arrIngresos.length) {
                return "";
            }
            if (!this.arrRetenciones.length) {
                return "Sin retenciones, el recaudo se guarda sin comprobante contable: la entrada al banco no queda registrada en la contabilidad.";
            }
            const avisos = [];
            if (this.diferencia !== 0) {
                avisos.push(`El comprobante se hace por las retenciones ($${this.$formatNumber(this.totalRetenciones)}), no por el valor del recaudo ($${this.$formatNumber(this.total)}).`);
            }
            if (new Set(this.arrIngresos.map((linea) => linea.code)).size > 1) {
                avisos.push(`Todo se acredita a la cuenta de la última fuente agregada: ${this.arrIngresos.at(-1).name}.`);
            }
            return avisos.join(" ");
        },
        textoSinComprobante() {
            if (this.isRevisando) {
                return "Calculando…";
            }
            if (this.strErrorRevision) {
                return "No se puede armar el comprobante: el motivo está en el resumen.";
            }
            if (this.arrIngresos.length && !this.arrRetenciones.length) {
                return "Sin retenciones no se genera comprobante contable.";
            }
            return this.arrIngresos.length && !this.objCuenta ? "Elija la cuenta bancaria para ver el comprobante." : "Aquí verá las cuentas que se van a afectar.";
        },
        /** Todo lo que cambia el comprobante o los avisos. */
        paraRevisar() {
            return huella([this.strFecha, this.objCuenta?.account ?? "", this.strCentro, this.strDestino, this.arrIngresos, this.arrRetenciones]);
        },
        /** De lo que dependen las retenciones que se ofrecen y si se pueden contabilizar. */
        paraRetenciones() {
            return huella([this.strDestino, this.strCentro, this.strFecha]);
        },
    },
    watch: {
        paraRevisar() {
            clearTimeout(this.intEsperaRevision);
            this.isRevisando = true;
            this.intEsperaRevision = setTimeout(() => this.revisar(), 350);
        },
        paraRetenciones() {
            this.cargarRetenciones();
        },
        /** Al anularlo cambian los botones: se carga la página otra vez. */
        objDocumento(nuevo, anterior) {
            if (anterior !== null && nuevo.status !== anterior.status) {
                permitirSalida();
                setTimeout(() => window.location.reload(), 1500);
            }
        },
    },
    mounted() {
        // Al volver de modificar los parámetros de una retención en otra pestaña.
        if (Number(this.$refs.pageType.value) === CREAR) {
            window.addEventListener("focus", () => {
                if (this.arrOpciones.some((retencion) => retencion.issue)) {
                    this.cargarRetenciones();
                }
            });
        }
    },
    methods: {
        enMiles,
        suma,

        async iniciarCrear() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCentros = objData.centros;
            this.arrCuentas = objData.cuentas;
            this.arrFuentes = objData.fuentes;
            this.strVigencia = objData.vigencia;
            this.strCentro = this.arrCentros[0]?.code ?? "";
        },

        async cargarRetenciones() {
            const pedido = this.paraRetenciones;
            if (this.strDestino === "") {
                return;
            }
            const objData = await this.post("retenciones", { destino: this.strDestino, centro_costo: this.strCentro, fecha: this.strFecha });
            // Una respuesta que llega tarde no reemplaza la del último destino.
            if (pedido !== this.paraRetenciones) {
                return;
            }
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrOpciones = objData.retenciones;
            if (this.objRetencion === null) {
                this.strRetencion = "";
            }
            const ofrecidas = new Set(this.arrOpciones.map((retencion) => retencion.id));
            const quedan = this.arrRetenciones.filter((linea) => ofrecidas.has(linea.id));
            if (quedan.length < this.arrRetenciones.length) {
                this.arrRetenciones = quedan;
                this.alerta("Se quitaron las retenciones que no aplican para el nuevo destino.", "warning");
            }
        },

        abrirCuentas() {
            this.strBuscarCuenta = "";
            this.isModalCuentas = true;
            this.$nextTick(() => this.$refs.buscarCuenta?.focus());
        },

        elegirCuenta(cuenta) {
            this.objCuenta = cuenta;
            this.isModalCuentas = false;
        },

        textoCuenta(cuenta) {
            return [cuenta.number, cuenta.holder_name, cuenta.account_name, "cuenta contable " + cuenta.account].filter((parte) => parte).join(" · ");
        },

        urlRetencion(codigo) {
            return base_url + "/tesoreria/recursos/retenciones-pagos/editar/" + encodeURIComponent(codigo);
        },

        agregarIngreso() {
            const fuente = this.arrFuentes.find((opcion) => opcion.code === this.strFuente);
            const valor = parseNumber(this.strValorIngreso);
            if (!fuente || !(valor > 0)) {
                this.alerta(fuente ? "Escriba un valor mayor que cero." : "Escoja la fuente de recurso.", "warning");
                return;
            }
            this.arrIngresos.push({ code: fuente.code, name: fuente.name, value: valor });
            this.strFuente = "";
            this.strValorIngreso = "";
        },

        agregarRetencion() {
            const valor = parseNumber(this.strValorRetencion);
            if (this.objRetencion === null || this.objRetencion.issue || !(valor > 0)) {
                this.alerta(this.objRetencion?.issue || (this.objRetencion ? "Escriba un valor mayor que cero." : "Escoja la retención."), "warning");
                return;
            }
            this.arrRetenciones.push({ id: this.objRetencion.id, code: this.objRetencion.code, name: this.objRetencion.name, value: valor });
            this.strRetencion = "";
            this.strValorRetencion = "";
        },

        datos() {
            return {
                fecha: this.strFecha,
                concepto: this.strConcepto,
                destino: this.strDestino,
                cuenta: this.objCuenta?.account ?? "",
                centro_costo: this.strCentro,
                tercero: this.objTercero?.document ?? "",
                ingresos: JSON.stringify(this.arrIngresos.map((linea) => ({ fuente: linea.code, valor: linea.value }))),
                retenciones: JSON.stringify(this.arrRetenciones.map((linea) => ({ retencion: linea.id, valor: linea.value }))),
            };
        },

        /** Trae el comprobante y los avisos de lo que hay en pantalla. */
        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            const objData = await this.post("previsualizar", this.datos());
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            if (objData.status) {
                this.strLetras = objData.letras;
                this.strErrorFecha = objData.error_fecha;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
            }
        },

        save() {
            if (this.strFuente !== "" || this.strValorIngreso !== "" || this.strRetencion !== "" || this.strValorRetencion !== "") {
                this.alerta("Tiene un ingreso o una retención sin agregar: agréguelo a la lista, o bórrelo, antes de guardar.", "warning");
                return;
            }
            this.guardarDocumento(this.datos(), this.strAvisoContable);
        },
    },
});
