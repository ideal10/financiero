/**
 * Tesorería > Recibo de caja > Crear. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Recaudos/ReciboCajaController.php (ver
 * docs/es/tesoreria/recibo-caja.md). Buscar y Ver están en recibo_caja.js.
 *
 * La liquidación, los rubros, el comprobante y los avisos los trae el servidor
 * en `previsualizar`, con las mismas reglas con que guarda.
 */
import { round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella } from "../../utils/cambios_sin_guardar.js";
import { enMiles, formatNumber, parseNumber } from "../../utils/numeros.js";
import { documentoComun, montar, ymd } from "../documento_comun.js";

const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const hoy = new Date();
const urlBase = base_url + "/tesoreria/recaudos/recibos-caja/";

/** Dónde se abre la liquidación de cada tipo de recaudo. */
const urlLiquidaciones = {
    1: base_url + "/teso-predialver.php?idpredial=",
    2: base_url + "/teso-industriaver.php?idrecaudo=",
    3: base_url + "/tesoreria/ingresos/otros-recaudos/ver/",
};

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "recibo",
        articulo: "el recibo",
        plural: "recibos",
        desde: ymd(hoy),
        alAnular: "",
    })],
    data() {
        return {
            tipos: {
                1: { nombre: "Predial", detalle: "Liquidación del impuesto predial", busqueda: "Número, documento, propietario, concepto o código catastral" },
                2: { nombre: "Industria y comercio", detalle: "Declaración, completa o por cuotas", busqueda: "Número, documento, contribuyente o año gravable" },
                3: { nombre: "Otros recaudos", detalle: "Liquidación de otros tributos", busqueda: "Número, documento, contribuyente o concepto" },
            },
            modos: {
                caja: { nombre: "Caja", detalle: "Se recibió en una caja de la entidad" },
                banco: { nombre: "Banco", detalle: "Entró a una cuenta bancaria" },
            },
            pagos: { "": "Lo liquidado", mayor: "Mayor valor", menor: "Menor valor" },
            destinosMayor: { ingreso: "Ingreso", saldo: "Saldo a favor" },
            isCargado: false,
            intConsecutivo: "",
            /** Las cajas activas, la principal primero. */
            arrCajas: [],
            arrCuentas: [],

            strTipo: "",
            /** El número escrito o escogido; objLiquidacion es la que encontró el servidor. */
            strLiquidacion: "",
            objLiquidacion: null,
            urlTerceros: urlBase + "terceros",
            /** El que se escogió en vez del de la liquidación. */
            objOtroContribuyente: null,
            strModo: "",
            intCaja: null,
            objCuenta: null,
            /** Las cuentas además de objCuenta, si entró en varias; valor es lo escrito, con comas. */
            arrOtrasCuentas: [],
            /** Si la ventana de cuentas es para agregar otra y no para la principal. */
            isOtraCuenta: false,
            strPago: "",
            strRecibido: "",
            strDestinoMayor: "",
            /** Lo de Parámetros Tesorería (AjustesRecibo); lo vacío no se puede usar. */
            objAjustes: { short_account: "", short_limit: 0, excess_income: "", excess_income_name: "", credit_account: "" },
            strFecha: ymd(hoy),
            /** Solo cuenta si la fecha es de otro año. */
            strVigenciaElegida: "",
            strConcepto: "",
            /** El que se propuso de la liquidación, para saber si el usuario escribió otro. */
            strConceptoPropuesto: "",
            strNota: "",

            // Lo que respondió `previsualizar`
            arrPresupuesto: [],
            arrComprobante: [],
            strErrorLiquidacion: "",
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            /** El último recibo, si la fecha es anterior a la suya; hay que aceptar el aviso. */
            objAvisoFecha: null,
            isAvisoAceptado: false,
            isRevisando: false,
            intRevision: 0,
            /** El documento de predial que AMS confirmó: el que se cambie se le pregunta. */
            strConfirmada: "",
            /** Lo pide _comprobante_previo.php: aquí siempre es lo que quedaría. */
            isVistaPrevia: true,

            isModalLiquidaciones: false,
            strBuscarLiquidacion: "",
            arrLiquidaciones: [],
            intTotalLiquidaciones: 0,
            intPaginaLiquidaciones: 1,
            intPaginasLiquidaciones: 1,

            isModalCuentas: false,
            strBuscarCuenta: "",
        };
    },
    computed: {
        /** La fecha que viene puesta no cuenta: no es trabajo que se pierda. */
        hayCambios() {
            return [this.strTipo, this.strModo, this.strConcepto.trim(), this.strNota.trim()].some((valor) => valor !== "");
        },
        objContribuyente() {
            return this.objOtroContribuyente ?? { document: this.objLiquidacion.third_party, name: this.objLiquidacion.third_party_name };
        },
        isOtroContribuyente() {
            return this.objOtroContribuyente !== null && this.objOtroContribuyente.document !== this.objLiquidacion?.third_party;
        },
        /** Al escribir el año a mano pasa por 0002, 0020…: esas no se revisan. */
        isFechaValida() {
            return this.strFecha >= "2000-01-01";
        },
        /** El dinero no puede entrar antes de liquidarse; el mismo día sí. */
        isFechaAnterior() {
            return this.isFechaValida && this.objLiquidacion !== null && this.strFecha < this.objLiquidacion.date;
        },
        /** Una fecha que no sirve no se acepta: primero se corrige. */
        objAviso() {
            return this.isFechaAnterior ? null : this.objAvisoFecha;
        },
        /** La del año en curso y, si es otra, la de la fecha. */
        vigencias() {
            const actual = String(hoy.getFullYear());
            const anio = this.strFecha.slice(0, 4);
            return !this.isFechaValida || anio === actual ? [actual] : [anio, actual].sort();
        },
        /** Con fecha de otro año hay que elegirla: de ella dependen los ingresos de predial. */
        strVigencia() {
            if (this.vigencias.length === 1) {
                return this.vigencias[0];
            }
            return this.vigencias.includes(this.strVigenciaElegida) ? this.strVigenciaElegida : "";
        },
        isDestinoListo() {
            return this.strModo === "banco" ? this.objCuenta !== null : this.strModo === "caja" && this.intCaja !== null;
        },
        dblRecibido() {
            return this.strPago === "" ? round2(this.objLiquidacion?.total) : parseNumber(this.strRecibido);
        },
        /** El del recibo; mientras no esté completo lo recibido, el liquidado, como la vista previa. */
        dblTotal() {
            return this.isPagoListo ? this.dblRecibido : round2(this.objLiquidacion?.total);
        },
        dblDiferencia() {
            return Math.abs(round2(this.dblRecibido - round2(this.objLiquidacion?.total)));
        },
        /** Lo que queda para la cuenta principal. */
        dblPrincipal() {
            return round2(this.dblRecibido - this.arrOtrasCuentas.reduce((total, cuenta) => total + parseNumber(cuenta.valor), 0));
        },
        /** Lo mismo que revisa PagoRecibo al guardar, para decirlo mientras se escribe. */
        strErrorPago() {
            const total = round2(this.objLiquidacion?.total);
            const falta = " Se configura en Parametrización › Parámetros Tesorería.";
            if (this.strPago === "menor") {
                if (this.objAjustes.short_account === "" || !this.objAjustes.short_limit) {
                    return "La entidad no ha definido la cuenta y el tope del menor valor pagado." + falta;
                }
                if (this.dblRecibido > 0 && this.dblRecibido >= total) {
                    return "El valor recibido debe ser menos que lo liquidado ($" + formatNumber(total) + ").";
                }
                if (this.dblRecibido > 0 && this.dblDiferencia > this.objAjustes.short_limit) {
                    return "Faltan $" + formatNumber(this.dblDiferencia) + " y el tope del menor valor pagado es $" + formatNumber(this.objAjustes.short_limit) + ".";
                }
            }
            if (this.strPago === "mayor") {
                if (this.strDestinoMayor === "ingreso" && this.objAjustes.excess_income === "") {
                    return "La entidad no ha definido el ingreso del mayor valor pagado." + falta;
                }
                if (this.strDestinoMayor === "saldo" && this.objAjustes.credit_account === "") {
                    return "La entidad no ha definido la cuenta de los saldos a favor." + falta;
                }
                if (this.dblRecibido > 0 && this.dblRecibido <= total) {
                    return "El valor recibido debe ser más que lo liquidado ($" + formatNumber(total) + ").";
                }
            }
            return "";
        },
        textoPago() {
            if (this.strPago === "menor") {
                return "La liquidación queda pagada. Lo que falta, hasta $" + formatNumber(this.objAjustes.short_limit) + ", va a la cuenta " + this.objAjustes.short_account + " y al presupuesto solo pasa lo recibido.";
            }
            return {
                ingreso: "Lo que sobra es un ingreso de la entidad (" + this.objAjustes.excess_income + " " + this.objAjustes.excess_income_name + ") y suma en su rubro, si lo tiene.",
                saldo: "Lo que sobra se le debe al contribuyente: va a la cuenta " + this.objAjustes.credit_account + " y no pasa al presupuesto.",
            }[this.strDestinoMayor] ?? "Elija si lo que sobra es un ingreso de la entidad o un saldo a favor del contribuyente.";
        },
        isPagoListo() {
            return this.strPago === "" || (this.dblRecibido > 0 && this.strErrorPago === "" && (this.strPago === "menor" || this.strDestinoMayor !== ""));
        },
        isRepartoListo() {
            return !this.arrOtrasCuentas.length || (this.dblPrincipal > 0 && this.arrOtrasCuentas.every((cuenta) => parseNumber(cuenta.valor) > 0));
        },
        arrIngresos() {
            return this.objLiquidacion?.lines ?? [];
        },
        cuentasFiltradas() {
            const texto = sinTildes(this.strBuscarCuenta.trim());
            return this.arrCuentas.filter((cuenta) => sinTildes([cuenta.number, cuenta.holder, cuenta.holder_name, cuenta.account, cuenta.account_name].join(" ")).includes(texto));
        },
        urlLiquidacion() {
            return urlLiquidaciones[this.strTipo] + encodeURIComponent(this.objLiquidacion.number);
        },
        textoSinRubros() {
            if (this.isRevisando) {
                return "Calculando…";
            }
            if (this.objLiquidacion === null) {
                return "Aquí verá los rubros en que se recauda.";
            }
            if (!this.isFechaValida || this.strVigencia === "") {
                return "Elija la fecha y la vigencia.";
            }
            return this.strErrorRevision ? "No se pueden calcular los rubros: el motivo está en el resumen." : "Estos ingresos no afectan el presupuesto.";
        },
        textoSinComprobante() {
            if (this.isRevisando) {
                return "Calculando…";
            }
            if (this.objLiquidacion === null) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            if (!this.isFechaValida || this.strVigencia === "") {
                return "Elija la fecha y la vigencia.";
            }
            if (this.strErrorRevision) {
                return "No se puede armar el comprobante: el motivo está en el resumen.";
            }
            return "Elija la caja o la cuenta bancaria para ver el comprobante.";
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Tipo de recaudo", listo: this.strTipo !== "" },
                { nombre: "Liquidación", listo: this.objLiquidacion !== null },
                { nombre: { caja: "Caja", banco: "Cuenta bancaria" }[this.strModo] ?? "Caja o cuenta bancaria", listo: this.isDestinoListo },
                { nombre: "Fecha", listo: this.isFechaValida },
            ];
            if (this.strPago !== "") {
                lista.push({ nombre: this.strPago === "mayor" ? "Mayor valor pagado: cuánto se recibió y cómo queda" : "Menor valor pagado: cuánto se recibió", listo: this.isPagoListo });
            }
            if (this.arrOtrasCuentas.length) {
                lista.push({ nombre: "Cuánto entró a cada cuenta bancaria", listo: this.isRepartoListo });
            }
            if (this.vigencias.length > 1) {
                lista.push({ nombre: "Vigencia", listo: this.strVigencia !== "" });
            }
            if (this.isFechaAnterior) {
                lista.push({ nombre: "Fecha desde la de la liquidación (" + this.fechaCorta(this.objLiquidacion.date) + ")", listo: false });
            }
            if (this.objAviso) {
                lista.push({ nombre: "Aceptar el aviso de la fecha", listo: this.isAvisoAceptado });
            }
            if (!this.isPeriodoAbierto) {
                lista.push({ nombre: "Fecha en un periodo que usted tenga abierto", listo: false });
            }
            if (this.strErrorRevision !== "") {
                lista.push({ nombre: "Corregir lo que dice el aviso", listo: false });
            }
            return lista;
        },
        /** Todo lo que cambia la liquidación, los rubros, el comprobante o los avisos. */
        paraRevisar() {
            return huella([this.strTipo, this.strLiquidacion, this.isFechaValida && this.strFecha, this.strVigencia, this.strModo, this.intCaja, this.objCuenta?.number ?? "", this.isPagoListo && this.pago(), this.isRepartoListo && this.cuentas()]);
        },
    },
    watch: {
        paraRevisar() {
            this.revisar();
        },
        /** El contribuyente escogido era para la liquidación anterior. */
        "objLiquidacion.number"(numero) {
            if (numero !== undefined) {
                this.objOtroContribuyente = null;
                this.elegirPago("");
                this.arrOtrasCuentas = [];
            }
        },
        /** Lo aceptado vale para la fecha y el recibo que se leyeron. */
        strFecha() {
            this.isAvisoAceptado = false;
        },
        objAvisoFecha(aviso, anterior) {
            if (aviso?.number !== anterior?.number) {
                this.isAvisoAceptado = false;
            }
        },
    },
    methods: {
        enMiles,
        suma: (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0)),

        async iniciarCrear() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.intConsecutivo = objData.consecutivo;
            this.arrCajas = objData.cajas;
            this.arrCuentas = objData.cuentas;
            this.objAjustes = objData.ajustes;
            this.isCargado = true;
        },

        datos() {
            return {
                tipo: this.strTipo,
                liquidacion: this.strLiquidacion,
                fecha: this.strFecha,
                vigencia: this.strVigencia,
                numero: this.intConsecutivo,
                modo: this.strModo,
                cuenta: this.objCuenta?.number ?? "",
                cash_box: this.intCaja ?? "",
                tercero: this.isOtroContribuyente ? this.objOtroContribuyente.document : "",
                concepto: this.strConcepto,
                nota: this.strNota,
                acepta_aviso: this.objAviso && this.isAvisoAceptado ? this.objAviso.number : "",
                ...this.pago(),
                cuentas: this.cuentas(),
            };
        },

        pago() {
            return { pago: this.strPago, recibido: this.strPago ? this.dblRecibido : "", mayor_destino: this.strPago === "mayor" ? this.strDestinoMayor : "" };
        },

        /** Todas las cuentas, la principal primero; vacío si es una sola. */
        cuentas() {
            if (!this.arrOtrasCuentas.length || this.objCuenta === null) {
                return "";
            }
            return JSON.stringify([{ number: this.objCuenta.number, value: this.dblPrincipal }, ...this.arrOtrasCuentas.map(({ number, valor }) => ({ number, value: parseNumber(valor) }))]);
        },

        /**
         * Lo que se manda a revisar: mientras se escribe el valor recibido o el
         * reparto se ven los rubros y el comprobante de lo liquidado.
         */
        datosRevision() {
            const datos = this.datos();
            if (!this.isPagoListo) {
                return { ...datos, pago: "", recibido: "", mayor_destino: "", cuentas: "" };
            }
            return this.isRepartoListo ? datos : { ...datos, cuentas: "" };
        },

        /** Trae la liquidación, los rubros y el comprobante de lo que hay en pantalla. */
        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            const isCompleto = this.strTipo !== "" && this.strLiquidacion !== "" && this.isFechaValida && this.strVigencia !== "";
            const liquidacion = this.strTipo + ":" + this.strLiquidacion;
            this.isRevisando = isCompleto;
            const objData = isCompleto
                ? await this.post("previsualizar", { ...this.datosRevision(), consultar: liquidacion === this.strConfirmada ? "" : 1 })
                : { status: false, msg: "" };
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.strConfirmada = objData.status ? liquidacion : "";
            this.strErrorLiquidacion = objData.status ? "" : objData.msg;
            this.strErrorRevision = objData.status ? objData.error : "";
            this.arrPresupuesto = objData.status ? objData.presupuesto : [];
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.isPeriodoAbierto = objData.status ? objData.periodo_abierto : true;
            this.strFechaRevisada = objData.status ? fecha : "";
            this.objAvisoFecha = objData.status ? objData.aviso_fecha : null;
            this.strLetras = objData.status ? objData.letras : "";
            if (objData.status) {
                this.objLiquidacion = objData.liquidacion;
            } else if (isCompleto || this.objLiquidacion?.number !== this.strLiquidacion) {
                // Mientras falta la fecha o la vigencia se sigue viendo la que ya se encontró.
                this.objLiquidacion = null;
            }
            if (objData.status) {
                this.proponerConcepto(objData.liquidacion.concept);
            }
        },

        /** De cuándo es lo que muestra la lista de un documento de predial. */
        antiguedadCopia({ synced_at: fecha }) {
            return fecha === "" ? "copia sin fecha" : "copia del " + this.fechaCorta(fecha.slice(0, 10)) + " a las " + fecha.slice(11, 16);
        },

        /** El de la liquidación, si no se ha escrito otro. */
        proponerConcepto(concepto) {
            if (concepto === this.strConceptoPropuesto) {
                return;
            }
            if (this.strConcepto.trim() === "" || this.strConcepto === this.strConceptoPropuesto) {
                this.strConcepto = concepto;
            }
            this.strConceptoPropuesto = concepto;
        },

        // ---------- Qué se recauda ----------

        elegirTipo(tipo) {
            if (tipo === this.strTipo) {
                return;
            }
            this.strTipo = tipo;
            this.strLiquidacion = "";
            this.objOtroContribuyente = null;
            if (this.strConcepto === this.strConceptoPropuesto) {
                this.strConcepto = "";
            }
            this.strConceptoPropuesto = "";
            this.$nextTick(() => this.$refs.liquidacion.focus());
        },

        abrirLiquidaciones() {
            this.strBuscarLiquidacion = "";
            this.arrLiquidaciones = [];
            this.intTotalLiquidaciones = 0;
            this.intPaginasLiquidaciones = 1;
            this.isModalLiquidaciones = true;
            this.$nextTick(() => this.$refs.buscarLiquidacion?.focus());
            this.buscarLiquidaciones(1);
        },

        async buscarLiquidaciones(pagina) {
            this.isLoading = true;
            const objData = await this.post("liquidaciones", { tipo: this.strTipo, buscar: this.strBuscarLiquidacion, pagina });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrLiquidaciones = objData.data;
            this.intTotalLiquidaciones = objData.total;
            this.intPaginaLiquidaciones = pagina;
            this.intPaginasLiquidaciones = objData.paginas;
        },

        elegirLiquidacion(fila) {
            this.strLiquidacion = fila.number;
            this.isModalLiquidaciones = false;
        },

        // ---------- Dónde entró el dinero ----------

        /** Caja propone la principal. */
        elegirModo(modo) {
            if (modo === this.strModo) {
                return;
            }
            this.strModo = modo;
            this.objCuenta = null;
            this.arrOtrasCuentas = [];
            this.intCaja = modo === "caja" ? this.arrCajas.find((caja) => caja.is_primary)?.id ?? null : null;
        },

        /** Vuelve a cero lo recibido: era para la otra opción. */
        elegirPago(pago) {
            if (pago === this.strPago) {
                return;
            }
            this.strPago = pago;
            this.strRecibido = "";
            this.strDestinoMayor = "";
            if (pago !== "") {
                this.$nextTick(() => this.$refs.recibido?.focus());
            }
        },

        abrirOtraCuenta() {
            this.abrirCuentas();
            this.isOtraCuenta = true;
        },

        abrirCuentas() {
            this.isOtraCuenta = false;
            this.strBuscarCuenta = "";
            this.isModalCuentas = true;
            this.$nextTick(() => this.$refs.buscarCuenta?.focus());
        },

        /** El recibo guarda la cuenta por su número: sin él no se puede usar. */
        elegirCuenta(cuenta) {
            if (cuenta.number.trim() === "") {
                this.alerta("Esa cuenta no tiene número de cuenta bancaria: complételo en las cuentas bancarias o elija otra.", "warning");
                return;
            }
            const otras = this.isOtraCuenta ? [this.objCuenta, ...this.arrOtrasCuentas] : this.arrOtrasCuentas;
            if (otras.some((otra) => otra.account === cuenta.account)) {
                this.alerta("Esa cuenta ya está en el recibo: elija otra.", "warning");
                return;
            }
            if (this.isOtraCuenta) {
                this.arrOtrasCuentas.push({ ...cuenta, valor: "" });
            } else {
                this.objCuenta = cuenta;
            }
            this.isModalCuentas = false;
        },

        textoCuenta(cuenta) {
            return [cuenta.number, cuenta.holder_name, cuenta.account_name, "cuenta contable " + cuenta.account].filter((parte) => parte).join(" · ");
        },

        // ---------- Guardar ----------

        async save() {
            if (this.isRevisando) {
                return;
            }
            if (!this.isPagoListo || !this.isRepartoListo) {
                this.alerta(!this.isPagoListo ? this.strErrorPago || "Complete cuánto se recibió" + (this.strPago === "mayor" ? " y cómo queda el mayor valor." : ".") : "Escriba cuánto entró a cada cuenta; a la primera le debe quedar algo.", "warning");
                return;
            }
            const rechazo = await this.guardarDocumento(this.datos());
            // Si otro usuario guardó un recibo, llega el siguiente número y puede cambiar el aviso.
            if (rechazo?.consecutivo) {
                this.intConsecutivo = rechazo.consecutivo;
                this.revisar();
            }
        },
    },
});
