/**
 * Tesorería > Pago > Obligaciones: Crear, Buscar y Ver, que también cambia y
 * anula una pendiente de pago. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Pagos/ObligacionesController.php (ver
 * docs/es/tesoreria/obligaciones.md).
 *
 * La base, las retenciones, el neto y el comprobante los calcula el servidor en
 * `previsualizar`, con las mismas reglas con que guarda.
 */
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { CREAR, documentoComun, montar, VER, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/pagos/obligaciones/";
const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const hoy = new Date();
const sinCalculo = () => ({ base: 0, retenido: 0, neto: 0 });
/** Lo que se espera a que termine de escribir en una ventana de búsqueda. */
const ESPERA_ESCRIBIR = 300;
/** Los pasos del formulario, con lo que se hace en cada uno. */
const PASOS = [
    { nombre: "Compromiso", ayuda: "Elija el RP: trae el tercero, el concepto, los rubros y las retenciones." },
    { nombre: "Valor", ayuda: "Escriba cuánto se obliga de cada rubro y el IVA, o 0 si no lleva." },
    { nombre: "Retenciones", ayuda: "Revise las que sugiere el destino de compra; si hace falta, ajuste, quite o agregue." },
    { nombre: "Revisar y guardar", ayuda: "Revise los datos y el comprobante antes de guardar. Para corregir, haga clic en el paso." },
];
const REVISAR = PASOS.length;

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "obligacion",
        articulo: "la obligación",
        plural: "obligaciones",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "",
        filtros: { rp: "", egreso: "", clase: "" },
        sinFechas: ["rp", "egreso"],
    })],
    data() {
        return {
            isEditable: false,
            intPaso: 1,
            /** Hasta dónde ha llegado: un paso sin visitar no se marca como hecho. */
            intPasoMaximo: 1,
            /** Quiso seguir con el paso incompleto: ahora sí se dice qué falta. */
            isFaltaVisible: false,
            isOtrosAbierto: false,
            urlTerceros: urlBase + "terceros",
            /** Las retenciones activas, para agregarlas. */
            arrCatalogo: [],

            strFecha: ymd(hoy),
            objRp: null,
            strTercero: "",
            strNombreTercero: "",
            strConcepto: "",
            isAnticipo: false,
            isComision: false,
            strIva: "",
            isIvaDescontable: false,
            objCuentaIva: null,
            strPagoAnterior: "",
            /** Los rubros del RP, con `valor` (lo que se obliga) y `par` (débito|crédito). */
            arrRubros: [],
            /** {id, code, name, percentage, on_vat, base, valor, ajustar}: base y valor vacíos si son los calculados. */
            arrRetenciones: [],
            /** Dónde estaba cada retención que se quitó, por id. */
            objPosiciones: {},
            /** Las obligaciones anteriores del RP, con `marcado` y `valor`. */
            arrPagos: [],
            strRetencion: "",
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            // Las ventanas
            isModalRps: false,
            strBuscarRp: "",
            arrRps: [],
            intTotalRps: 0,
            isModalCuentasIva: false,
            strBuscarCuenta: "",
            arrCuentasIva: [],
            intTotalCuentas: 0,
            isBuscandoModal: false,
            intBusquedaModal: 0,
            intEsperaModal: null,

            // Lo que respondió `previsualizar`
            objCalculo: sinCalculo(),
            /** Las retenciones calculadas, por id. */
            objRetenciones: {},
            arrComprobante: [],
            arrAvisos: [],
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
        numIva() {
            return parseNumber(this.strIva);
        },
        /** Vacío no es cero: quien obliga responde por decir que no lleva IVA. */
        isIvaEscrito() {
            return this.strIva.trim() !== "";
        },
        total() {
            return round2(this.arrRubros.reduce((total, rubro) => total + parseNumber(rubro.valor), 0));
        },
        saldoFinal() {
            return round2((this.objRp?.balance ?? 0) - this.total);
        },
        cuentaIva() {
            return this.numIva > 0 && this.isIvaDescontable ? this.objCuentaIva?.account ?? "" : "";
        },
        /** Todo lo que se guarda. */
        formulario() {
            const numero = (texto) => (texto === "" ? "" : parseNumber(texto));
            return {
                fecha: this.strFecha,
                rp: this.objRp?.number ?? "",
                tercero: this.strTercero,
                concepto: this.strConcepto.trim(),
                iva: numero(this.strIva),
                cuenta_iva: this.cuentaIva,
                pago_anterior: parseNumber(this.strPagoAnterior),
                anticipo: this.isAnticipo ? "1" : "",
                comision: this.isComision ? "1" : "",
                rubros: JSON.stringify(this.arrRubros.filter((rubro) => parseNumber(rubro.valor) > 0).map((rubro) => {
                    const [debito, credito] = rubro.par === "" ? ["", ""] : rubro.par.split("|");
                    return { linea: rubro.line, valor: parseNumber(rubro.valor), debito, credito };
                })),
                retenciones: JSON.stringify(this.arrRetenciones.map((retencion) => ({ id: retencion.id, base: numero(retencion.base), valor: numero(retencion.valor) }))),
                pagos: JSON.stringify(this.arrPagos.filter((pago) => pago.marcado).map((pago) => ({ orden: pago.order, valor: parseNumber(pago.valor) }))),
            };
        },
        huellaActual() {
            return huella([this.formulario, this.numIva > 0 && this.isIvaDescontable]);
        },
        hayCambios() {
            if (this.objDocumento !== null) {
                return this.isEditable && this.huellaActual !== this.strOriginal;
            }
            return this.objRp !== null || this.strTercero !== "" || this.strConcepto.trim() !== "" || this.strIva !== "";
        },
        /** En Ver, sin cambios se muestra el comprobante guardado. */
        isVistaPrevia() {
            return this.objDocumento === null || this.hayCambios;
        },
        /** Las activas que trae la radicación del destino de compra del RP. */
        arrSugeridas() {
            return this.arrCatalogo.filter((retencion) => this.objRp?.withholdings.includes(retencion.id));
        },
        /** Primero las sugeridas, aunque se hayan quitado, y después las agregadas; cada una dice de dónde viene. */
        filasRetenciones() {
            const sugeridas = this.objRp?.withholdings ?? [];
            const aplicadas = this.arrRetenciones.map((retencion) => {
                const esSugerida = sugeridas.includes(retencion.id);
                const esManual = retencion.base !== "" || retencion.valor !== "";
                const [origen, clase] = esSugerida ? (esManual ? ["Sugerida, ajustada", "badge-warning"] : ["Sugerida", "badge-success"]) : ["Agregada", "badge-info"];
                return { retencion, origen, clase, esSugerida, esManual, aplicada: true };
            });
            const quitadas = this.arrSugeridas
                .filter((retencion) => !this.arrRetenciones.some((aplicada) => aplicada.id === retencion.id))
                .map((retencion) => ({ retencion, origen: "No se aplica", clase: "badge-danger", esSugerida: true, esManual: false, aplicada: false }));
            const orden = (fila) => (fila.esSugerida ? sugeridas.indexOf(fila.retencion.id) : sugeridas.length);
            return [...aplicadas, ...quitadas].sort((una, otra) => orden(una) - orden(otra));
        },
        /** En qué se aparta de lo sugerido: "1 agregada", "1 ajustada", "1 que no se aplica". */
        cambiosRetenciones() {
            const cuenta = (condicion) => this.filasRetenciones.filter(condicion).length;
            const agregadas = cuenta((fila) => !fila.esSugerida);
            const ajustadas = cuenta((fila) => fila.esSugerida && fila.esManual);
            const quitadas = cuenta((fila) => !fila.aplicada);
            return [
                agregadas ? `${agregadas} ${agregadas === 1 ? "agregada" : "agregadas"}` : "",
                ajustadas ? `${ajustadas} ${ajustadas === 1 ? "ajustada" : "ajustadas"}` : "",
                quitadas ? `${quitadas} que no se ${quitadas === 1 ? "aplica" : "aplican"}` : "",
            ].filter((texto) => texto);
        },
        /** Las sugeridas que se quitaron se vuelven a aplicar en su fila. */
        retencionesDisponibles() {
            return this.arrCatalogo.filter((retencion) => !this.filasRetenciones.some((fila) => fila.retencion.id === retencion.id));
        },
        textoSinComprobante() {
            if (this.total <= 0) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            return this.isRevisando ? "Calculando…" : "No se puede armar el comprobante: el motivo está en el aviso.";
        },
        strSinValor() {
            const sinValor = this.arrRetenciones.filter((retencion) => retencion.percentage <= 0 && !(parseNumber(retencion.valor) > 0));
            return sinValor.length ? `Sin valor, porque no tienen porcentaje: ${sinValor.map((retencion) => retencion.code + " - " + retencion.name).join(", ")}. Escríbalo o quítelas.` : "";
        },
        /** Lo que hay que revisar, pero no impide guardar. */
        avisos() {
            return [...this.arrAvisos, ...(this.strSinValor ? [this.strSinValor] : [])];
        },
        /** Con una sola pareja de cuentas no hay nada que escoger: se ven en el comprobante. */
        hayCuentasPorRevisar() {
            return this.arrRubros.some((rubro) => rubro.accounts.length !== 1 || !rubro.posted);
        },
        hayOtrosValores() {
            return parseNumber(this.strPagoAnterior) > 0 || this.arrPagos.some((pago) => pago.marcado);
        },
        isOtrosVisible() {
            return this.isOtrosAbierto || this.hayOtrosValores;
        },
        pasos() {
            const cantidad = this.arrRetenciones.length;
            const resumenes = [
                this.objRp ? `RP ${this.objRp.number} · ${this.strNombreTercero || this.strTercero}` : "RP, tercero y concepto",
                this.total > 0 ? "$" + formatNumber(this.total) : "Rubros e IVA",
                this.objRp ? (cantidad ? `${cantidad} · $${formatNumber(this.objCalculo.retenido)}` : "Ninguna") : "Lo que se descuenta",
                "Comprobante contable",
            ];
            return PASOS.map((paso, indice) => ({
                numero: indice + 1,
                nombre: paso.nombre,
                resumen: resumenes[indice],
                hecho: indice + 1 < REVISAR && indice + 1 <= this.intPasoMaximo - 1 && this.faltantesDe(indice + 1).length === 0,
            }));
        },
        strAyuda() {
            if (this.objDocumento !== null && this.intPaso === REVISAR) {
                return "Pendiente de pago: puede cambiar todo menos el RP. Haga clic en el paso que quiere corregir.";
            }
            return PASOS[this.intPaso - 1].ayuda;
        },
        strFaltaPaso() {
            const faltantes = this.isFaltaVisible ? this.faltantesDe(this.intPaso) : [];
            return faltantes.length ? "Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") : "";
        },
        /** El motivo del servidor. Si es algo de un paso al que aún no llega, se le dice allá. */
        strErrorVisible() {
            const esDeAdelante = this.requisitos.some((requisito) => !requisito.listo && requisito.paso > this.intPaso && requisito.paso < REVISAR);
            return this.objRp === null || esDeAdelante ? "" : this.strErrorRevision;
        },
        /** Lo que hace falta para guardar, con el paso en que se corrige; el servidor lo revisa otra vez. */
        requisitos() {
            const conValor = this.arrRubros.filter((rubro) => parseNumber(rubro.valor) > 0);
            const lista = [
                { paso: 1, nombre: "RP", listo: this.objRp !== null },
                { paso: 1, nombre: "fecha", listo: this.strFecha !== "" },
            ];
            // Sin RP no se ven los demás campos.
            if (this.objRp !== null) {
                lista.push(
                    { paso: 1, nombre: "tercero", listo: this.strTercero !== "" },
                    { paso: 1, nombre: "concepto", listo: this.strConcepto.trim() !== "" },
                    { paso: 2, nombre: "valor de al menos un rubro", listo: this.total > 0 },
                    { paso: 2, nombre: "IVA (0 si no lleva)", listo: this.isIvaEscrito },
                );
            }
            const pendientes = [
                [1, "una fecha en un periodo que usted tenga abierto", this.strFecha !== "" && !this.isPeriodoAbierto],
                [2, "cuentas contables de cada rubro", conValor.some((rubro) => rubro.par.split("|")[0] === "")],
                [2, "no pasar del saldo de cada rubro", conValor.some((rubro) => this.excedeSaldo(rubro))],
                [2, "separar los rubros CSF y SSF en dos obligaciones", new Set(conValor.map((rubro) => rubro.medium)).size > 1],
                [2, "un IVA que no pase del valor de la obligación", this.total > 0 && this.numIva > this.total],
                [2, "cuenta del IVA descontable", this.numIva > 0 && this.isIvaDescontable && this.objCuentaIva === null],
                [2, "valor de cada obligación que se amortiza", this.arrPagos.some((pago) => pago.marcado && !(parseNumber(pago.valor) > 0))],
                [REVISAR, "corregir lo que dice el aviso", this.objRp !== null && this.strErrorRevision !== ""],
            ];
            return [...lista, ...pendientes.filter(([, , falta]) => falta).map(([paso, nombre]) => ({ paso, nombre, listo: false }))];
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
        /** El número del RP es de una vigencia: con otra sería otro RP. */
        strFecha(nueva, anterior) {
            if (this.objDocumento === null && this.objRp !== null && nueva !== "" && nueva.slice(0, 4) !== this.objRp.date.slice(0, 4)) {
                this.quitarRp();
                this.alerta(`El RP era de la vigencia ${anterior.slice(0, 4) || "anterior"}: elija uno de ${nueva.slice(0, 4)}.`, "warning");
            }
        },
        isAnticipo() {
            this.arrPagos.filter((pago) => !this.puedeAmortizar(pago)).forEach((pago) => Object.assign(pago, { marcado: false, valor: "" }));
        },
    },
    mounted() {
        const pagina = Number(this.$refs.pageType.value);
        this.isEditable = this.$refs.editable?.value === "1";
        if (pagina === VER) {
            protegerSalida(() => this.hayCambios);
        }
        if (pagina === CREAR) {
            this.cargarCatalogo();
            this.revisar();
            const rp = new URLSearchParams(window.location.search).get("rp") ?? "";
            if (/^\d+$/.test(rp)) {
                this.elegirRp(Number(rp));
            }
        }
    },
    methods: {
        enMiles,
        suma,

        // ---------- Los pasos ----------

        faltantesDe(paso) {
            return this.requisitos.filter((requisito) => !requisito.listo && requisito.paso === paso);
        },

        /** Atrás siempre se puede; adelante, hasta el primer paso incompleto. Dice si llegó. */
        irPaso(paso) {
            let destino = Math.min(paso, this.intPaso);
            while (destino < paso && this.faltantesDe(destino).length === 0) {
                destino++;
            }
            // Un paso anterior que quedó incompleto también detiene.
            const incompleto = PASOS.findIndex((_, indice) => indice + 1 < destino && this.faltantesDe(indice + 1).length > 0) + 1;
            if (paso > this.intPaso && incompleto > 0) {
                destino = incompleto;
            }
            this.isFaltaVisible = destino < paso;
            if (destino !== this.intPaso) {
                this.intPaso = destino;
                this.intPasoMaximo = Math.max(this.intPasoMaximo, destino);
                this.$nextTick(() => this.$refs.cuerpo?.scrollTo(0, 0));
            }
            return destino === paso;
        },

        claseEstado(estado) {
            return { S: "badge-warning", A: "badge-warning", P: "badge-success" }[estado] ?? "badge-danger";
        },

        /** El formulario está dentro del v-if del documento: en Ver aparece después de cargarlo. */
        cargarCatalogo() {
            this.arrCatalogo = JSON.parse(this.$refs.retenciones.value);
        },

        alCargarDocumento({ rp }) {
            this.objRp = rp;
            if (this.isEditable && rp !== null) {
                this.llenarFormulario(this.objDocumento, rp);
                this.intPaso = REVISAR;
                this.intPasoMaximo = REVISAR;
                this.$nextTick(() => this.cargarCatalogo());
            }
        },

        llenarFormulario(documento, rp) {
            this.strFecha = documento.date;
            this.strTercero = documento.third_party;
            this.strNombreTercero = documento.third_party_name;
            this.strConcepto = documento.concept;
            this.isAnticipo = documento.is_advance;
            this.isComision = documento.is_commission;
            this.strIva = formatNumber(documento.vat);
            this.isIvaDescontable = documento.vat_account !== "";
            this.objCuentaIva = documento.vat_account === "" ? null : { account: documento.vat_account, name: documento.accounting_entries.find((linea) => linea.account === documento.vat_account)?.name ?? "" };
            this.strPagoAnterior = documento.paid_before ? formatNumber(documento.paid_before) : "";
            const guardados = [...documento.lines];
            this.arrRubros = rp.lines.map((rubro) => {
                const posicion = guardados.findIndex((linea) => linea.key === rubro.key);
                const guardado = posicion < 0 ? null : guardados.splice(posicion, 1)[0];
                return this.nuevoRubro(rubro, guardado?.value ?? 0, guardado === null ? undefined : guardado.debit + "|" + guardado.credit);
            });
            this.arrRetenciones = documento.withholdings.map((retencion) => ({
                ...retencion,
                base: Math.abs(retencion.base - (retencion.on_vat ? documento.vat : documento.base)) > 0.004 ? formatNumber(retencion.base) : "",
                valor: retencion.written ? formatNumber(retencion.value) : "",
            }));
            this.arrPagos = rp.previous.map((pago) => {
                const valor = documento.amortizations.find((amortizacion) => amortizacion.order === pago.order)?.value ?? 0;
                return { ...pago, marcado: valor > 0, valor: valor ? formatNumber(valor) : "" };
            });
            // Lo calculado mientras responde `previsualizar`.
            this.objCalculo = { base: documento.base, retenido: documento.withheld, neto: documento.net };
            this.objRetenciones = Object.fromEntries(documento.withholdings.map((retencion) => [retencion.id, retencion]));
            this.strOriginal = this.huellaActual;
        },

        // ---------- El RP ----------

        abrirRps() {
            if (this.objDocumento !== null) {
                return;
            }
            if (this.strFecha === "") {
                this.alerta("Escriba primero la fecha: los RP son los de su vigencia.", "warning");
                return;
            }
            this.isModalRps = true;
            this.strBuscarRp = "";
            this.arrRps = [];
            this.getRps();
            this.$nextTick(() => this.$refs.textoRp?.focus());
        },

        escribirBusqueda(metodo) {
            clearTimeout(this.intEsperaModal);
            this.intEsperaModal = setTimeout(() => this[metodo](), ESPERA_ESCRIBIR);
        },

        /** Lo que respondió una ventana, o null si ya se pidió otra búsqueda. */
        async buscarEnVentana(ruta, datos) {
            clearTimeout(this.intEsperaModal);
            const busqueda = ++this.intBusquedaModal;
            this.isBuscandoModal = true;
            const objData = await this.post(ruta, datos);
            if (busqueda !== this.intBusquedaModal) {
                return null;
            }
            this.isBuscandoModal = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return null;
            }
            return objData;
        },

        async getRps() {
            const objData = await this.buscarEnVentana("rps", { fecha: this.strFecha, texto: this.strBuscarRp });
            if (objData !== null) {
                this.arrRps = objData.data;
                this.intTotalRps = objData.total;
            }
        },

        async elegirRp(numero) {
            const objData = await this.post("rp", { fecha: this.strFecha, rp: numero });
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            const rp = objData.rp;
            this.isModalRps = false;
            this.objRp = rp;
            this.intPasoMaximo = 1;
            this.isFaltaVisible = false;
            this.strTercero = rp.third_party;
            this.strNombreTercero = rp.third_party_name;
            this.strConcepto = rp.description.slice(0, 300);
            this.arrRubros = rp.lines.map((rubro) => this.nuevoRubro(rubro, 0));
            this.arrPagos = rp.previous.filter((pago) => pago.available > 0).map((pago) => ({ ...pago, marcado: false, valor: "" }));
            this.arrRetenciones = this.arrSugeridas.map(this.nuevaRetencion);
            this.obligarSaldo();
        },

        quitarRp() {
            this.objRp = null;
            this.arrRubros = [];
            this.arrPagos = [];
            this.arrRetenciones = [];
        },

        nuevoRubro(rubro, valor, par = undefined) {
            const unico = rubro.accounts.length === 1 ? rubro.accounts[0].debit + "|" + rubro.accounts[0].credit : "";
            return { ...rubro, valor: valor > 0 ? formatNumber(valor) : "", par: par ?? unico };
        },

        /** Con y sin situación de fondos van en obligaciones distintas: solo llena los del primero con saldo. */
        obligarSaldo() {
            const medio = this.arrRubros.find((rubro) => rubro.balance > 0)?.medium;
            this.arrRubros.forEach((rubro) => {
                rubro.valor = rubro.balance > 0 && rubro.medium === medio ? formatNumber(rubro.balance) : "";
            });
        },

        vaciarRubros() {
            this.arrRubros.forEach((rubro) => {
                rubro.valor = "";
            });
        },

        excedeSaldo(rubro) {
            return round2(parseNumber(rubro.valor) - rubro.balance) > 0;
        },

        elegirTercero(tercero) {
            this.strTercero = tercero.document;
            this.strNombreTercero = tercero.name;
        },

        // ---------- El IVA descontable ----------

        abrirCuentas() {
            this.isModalCuentasIva = true;
            this.strBuscarCuenta = "";
            this.arrCuentasIva = [];
            this.getCuentasIva();
            this.$nextTick(() => this.$refs.textoCuenta?.focus());
        },

        async getCuentasIva() {
            const objData = await this.buscarEnVentana("cuentas", { texto: this.strBuscarCuenta });
            if (objData !== null) {
                this.arrCuentasIva = objData.data;
                this.intTotalCuentas = objData.total;
            }
        },

        elegirCuentaIva(cuenta) {
            this.objCuentaIva = cuenta;
            this.isModalCuentasIva = false;
        },

        // ---------- Las retenciones ----------

        nuevaRetencion(retencion) {
            return { ...retencion, base: "", valor: "", ajustar: false };
        },

        agregarRetencion() {
            this.aplicarRetencion(this.strRetencion);
            this.strRetencion = "";
        },

        /** Vuelve al lugar de donde se quitó, para que quitar y aplicar no cuente como un cambio. */
        aplicarRetencion(id) {
            const retencion = this.arrCatalogo.find((item) => item.id === id);
            if (retencion) {
                this.arrRetenciones.splice(this.objPosiciones[id] ?? this.arrRetenciones.length, 0, this.nuevaRetencion(retencion));
            }
        },

        quitarRetencion(retencion) {
            const posicion = this.arrRetenciones.findIndex((aplicada) => aplicada.id === retencion.id);
            this.objPosiciones[retencion.id] = posicion;
            this.arrRetenciones.splice(posicion, 1);
        },

        async volverASugeridas() {
            const result = await Swal.fire({
                icon: "question",
                title: "¿Volver a las retenciones sugeridas?",
                text: `Se deshace lo que cambió (${this.cambiosRetenciones.join(", ")}) y quedan las del destino de compra, con lo calculado.`,
                showCancelButton: true,
                confirmButtonText: "Sí, volver",
                cancelButtonText: "Cancelar",
            });
            if (result.isConfirmed) {
                this.arrRetenciones = this.arrSugeridas.map(this.nuevaRetencion);
            }
        },

        calcularRetencion(retencion) {
            retencion.base = "";
            retencion.valor = "";
            retencion.ajustar = false;
        },

        /** Los campos se muestran al ajustarla, si algo se escribió a mano o si no hay porcentaje con qué calcular. */
        seAjusta(retencion) {
            return Boolean(retencion.ajustar || retencion.base || retencion.valor) || retencion.percentage <= 0;
        },

        mostrarCalculo(retencion, campo) {
            return formatNumber(this.objRetenciones[retencion.id]?.[campo] ?? 0);
        },

        textoRetencion(retencion) {
            if (retencion.valor) {
                return "Valor escrito a mano";
            }
            if (retencion.base) {
                return "Base escrita a mano";
            }
            return retencion.percentage <= 0 ? "Sin porcentaje: escriba el valor" : (retencion.on_vat ? "Se calcula sobre el IVA" : "Se calcula sobre la base");
        },

        // ---------- Los pagos anteriores ----------

        puedeAmortizar(pago) {
            return !this.isAnticipo || pago.is_advance;
        },

        marcarPago(pago) {
            pago.marcado = !pago.marcado;
            pago.valor = pago.marcado ? formatNumber(pago.available) : "";
        },

        // ---------- Lo que calcula el servidor ----------

        datos() {
            return this.objDocumento === null ? this.formulario : { obligacion: this.objDocumento.number, ...this.formulario };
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
            this.arrAvisos = objData.status ? objData.avisos : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            this.objCalculo = objData.status ? { base: objData.base, retenido: objData.retenido, neto: objData.neto } : sinCalculo();
            if (objData.status) {
                this.objRetenciones = Object.fromEntries(objData.retenciones.map((retencion) => [retencion.id, retencion]));
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
            }
        },

        // ---------- Guardar y anular ----------

        /** Desde cualquier paso, primero lleva a lo que falta o a revisar. */
        save() {
            if (this.objDocumento !== null && !this.hayCambios) {
                this.alerta("No hay cambios para guardar.", "warning");
                return;
            }
            if (this.intPaso !== REVISAR) {
                this.irPaso(REVISAR);
                return;
            }
            // Mientras revisa, los avisos y los valores son de antes del último cambio.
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
            const texto = ["Se vuelven a escribir el saldo del RP y el comprobante contable.", ...this.avisos].join(" ");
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

        async anularObligacion() {
            if (!this.objDocumento || this.isLoading) {
                return;
            }
            const result = await Swal.fire({
                icon: "warning",
                title: `¿Está seguro de anular la obligación ${this.objDocumento.number}?`,
                text: (this.hayCambios ? "Los cambios sin guardar se pierden. " : "") + `Su valor vuelve al saldo del RP ${this.objDocumento.rp} y también se anula su comprobante contable.`,
                showCancelButton: true,
                confirmButtonText: "Sí, anular",
                cancelButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { obligacion: this.objDocumento.number });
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
