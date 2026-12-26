/**
 * Tesorería > Pagos > Pago Recaudo Terceros: Crear, Buscar y Ver; y la misma
 * lista y Ver en Contabilidad > Reflejar documentos. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Pagos/PagoTerceros/PagoTercerosController.php y
 * ReflejarPagoTercerosController (ver docs/es/tesoreria/pago-recaudo-terceros.md).
 *
 * La pantalla solo dice qué se paga y en qué periodo: los valores, las cuentas
 * y el comprobante los calcula el servidor en `liquidar`, con las mismas reglas
 * con que guarda.
 */
import { round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { CREAR, documentoComun, montar, VER, ymd } from "../documento_comun.js";

const urlBase = base_url + (window.location.pathname.includes("/contabilidad/herramientas/") ? "/contabilidad/herramientas/pago-recaudo-terceros/" : "/tesoreria/pagos/terceros/");
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const hoy = new Date();
/** Los meses completos entre dos, contados desde el actual. */
const meses = (primero, ultimo) => ({ desde: ymd(new Date(hoy.getFullYear(), hoy.getMonth() + primero, 1)), hasta: ymd(new Date(hoy.getFullYear(), hoy.getMonth() + ultimo + 1, 0)) });
const trimestre = -(hoy.getMonth() % 3) - 3;
const periodos = [
    { nombre: "Mes anterior", ...meses(-1, -1) },
    { nombre: "Este mes", ...meses(0, 0) },
    { nombre: "Trimestre anterior", ...meses(trimestre, trimestre + 2) },
];

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "pago",
        articulo: "el pago",
        plural: "pagos",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "También se anula su comprobante contable, y lo que pagaba queda otra vez por pagar.",
        filtros: { documento: "", cuenta: "", pagado: "" },
        sinFechas: ["documento"],
    })],
    data() {
        return {
            urlTerceros: urlBase + "terceros",
            isEditable: false,
            arrConceptos: [],
            arrCuentas: [],
            hayCaja: false,
            arrPeriodos: periodos,

            objTercero: null,
            strFecha: ymd(hoy),
            strConcepto: "",
            /** cheque, transferencia o caja. */
            strForma: "transferencia",
            objCuenta: null,
            strDocumento: "",
            strDesde: periodos[0].desde,
            strHasta: periodos[0].hasta,
            isAjuste: false,
            isRecalcular: false,
            /** {kind, movement, code, name, destination} */
            arrElegidos: [],
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",
            /** La cuenta con que se guardó, si ya no se puede usar. */
            strBancoAnterior: "",

            // Lo que respondió `liquidar`
            arrGrupos: [],
            arrYaPagados: [],
            arrAvisos: [],
            numLiquidado: 0,
            numPagado: 0,
            arrComprobante: [],
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            isRevisando: false,
            intRevision: 0,
            intEsperaRevision: null,

            /** Los conceptos con sus documentos a la vista. */
            arrAbiertos: [],
            isModalCuentas: false,
            strBuscarCuenta: "",
            isModalConceptos: false,
            strBuscarConcepto: "",
            strTipoConcepto: "",
            /** N, D, M u "otro"; vacío muestra todos. */
            strDestino: "",
            isSoloTerceros: true,
        };
    },
    computed: {
        formasDePago() {
            return { transferencia: "Transferencia", cheque: "Cheque", ...(this.hayCaja || this.strForma === "caja" ? { caja: "Efectivo" } : {}) };
        },
        isPorBanco() {
            return this.strForma !== "caja";
        },
        huellaActual() {
            return huella(this.datos());
        },
        hayCambios() {
            if (this.objDocumento !== null && !this.isEditable) {
                return false;
            }
            return this.huellaActual !== this.strOriginal;
        },
        /** En Ver, sin cambios se muestra el comprobante guardado. */
        isVistaPrevia() {
            return this.objDocumento === null || this.hayCambios;
        },
        diferencia() {
            return round2(this.numPagado - this.numLiquidado);
        },
        /** Los elegidos con lo que se les liquidó, en el orden en que se eligieron. */
        gruposMostrados() {
            return this.arrElegidos.map((concepto) => {
                const grupo = this.arrGrupos.find((item) => this.clave(item) === this.clave(concepto));
                return grupo ?? { ...concepto, destination_label: this.nombreDestino(concepto.destination), total: 0, lines: [], is_pending: this.isRevisando };
            });
        },
        /** Un cheque solo sale de una cuenta corriente. */
        cuentasFiltradas() {
            const texto = sinTildes(this.strBuscarCuenta.trim());
            return this.arrCuentas.filter((cuenta) => (this.strForma !== "cheque" || cuenta.type === "Corriente") && sinTildes([cuenta.number, cuenta.holder, cuenta.holder_name, cuenta.account, cuenta.account_name].join(" ")).includes(texto));
        },
        /** Una fila por destino: cada uno se le paga a un tercero distinto. */
        conceptosPorDestino() {
            return this.arrConceptos.flatMap(({ destinations, ...concepto }) => (destinations.length ? destinations : [""]).map((destination) => ({ ...concepto, destination })));
        },
        conceptosFiltrados() {
            const texto = sinTildes(this.strBuscarConcepto.trim());
            return this.conceptosPorDestino.filter((concepto) => (this.strTipoConcepto === "" || concepto.kind === this.strTipoConcepto) && (this.strDestino === "" || this.clasificacion(concepto) === this.strDestino) && (!this.isSoloTerceros || concepto.third_party || this.isElegido(concepto)) && sinTildes(concepto.code + " " + concepto.name).includes(texto));
        },
        textoSinComprobante() {
            if (!this.arrElegidos.length) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            if (this.isRevisando) {
                return "Calculando…";
            }
            return this.strErrorRevision ? "No se puede armar el comprobante: el motivo está en el resumen." : "Elija de dónde sale el dinero para ver el comprobante.";
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Tercero", listo: this.objTercero !== null },
                { nombre: "Fecha del pago", listo: this.strFecha !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
            ];
            if (this.isPorBanco) {
                lista.push(
                    { nombre: "Cuenta bancaria", listo: this.objCuenta !== null },
                    { nombre: this.strForma === "cheque" ? "Número del cheque" : "Número de la transferencia", listo: this.strDocumento.trim() !== "" },
                );
            }
            lista.push(
                { nombre: "Periodo que se paga", listo: this.strDesde !== "" && this.strHasta !== "" && this.strDesde <= this.strHasta },
                { nombre: "Al menos una retención o un ingreso por pagar", listo: this.arrElegidos.length > 0 && this.numPagado > 0 },
            );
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
        /** Todo lo que cambia el comprobante. */
        huellaActual() {
            if (Number(this.$refs.pageType.value) !== CREAR && !this.isEditable) {
                return;
            }
            clearTimeout(this.intEsperaRevision);
            this.isRevisando = true;
            this.intEsperaRevision = setTimeout(() => this.revisar(), 350);
        },
        /** Al anular cambian los botones y el formulario: se carga la página otra vez. */
        objDocumento(nuevo, anterior) {
            if (anterior !== null && nuevo.status !== anterior.status) {
                permitirSalida();
                setTimeout(() => window.location.reload(), 1500);
            }
        },
    },
    async mounted() {
        const pagina = Number(this.$refs.pageType.value);
        this.isEditable = this.$refs.editable?.value === "1";
        if (pagina === CREAR) {
            this.strOriginal = this.huellaActual;
            this.revisar();
        }
        if (pagina === VER) {
            protegerSalida(() => this.hayCambios);
        }
        if (pagina === CREAR || this.isEditable) {
            await this.cargarCatalogos();
        }
    },
    methods: {
        suma: (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0)),

        // Los catálogos los carga mounted(), que sirve también a Ver.
        iniciarCrear() {},

        nombreTipo(tipo) {
            return { R: "Retención", I: "Ingreso" }[tipo] ?? "—";
        },

        nombreDestino(destino) {
            return { N: "Nacional", D: "Departamental", M: "Municipal" }[destino] ?? "";
        },

        /** El destino que se paga o, si su detalle no lo dice, el general de la retención. */
        clasificacion(concepto) {
            return concepto.destination || concepto.scope || "otro";
        },

        textoPeriodo(desde, hasta) {
            return desde ? this.fechaCorta(desde) + " a " + this.fechaCorta(hasta) : "—";
        },

        urlVer(numero) {
            return urlBase + "ver/" + numero;
        },

        async cargarCatalogos() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrConceptos = objData.conceptos;
            this.arrCuentas = objData.cuentas;
            this.hayCaja = objData.hay_caja;
            this.reconocerCuenta();
        },

        /** Lo llama getDatos() (documento_comun.js). */
        alCargarDocumento(objData) {
            if (this.isEditable) {
                this.llenarFormulario(objData.documento);
            }
        },

        llenarFormulario(documento) {
            this.objTercero = documento.third_party ? { document: documento.third_party, name: documento.third_party_name } : null;
            this.strFecha = documento.date;
            this.strConcepto = documento.concept;
            this.strForma = documento.payment_type || "transferencia";
            this.strDocumento = documento.document;
            this.strDesde = documento.from;
            this.strHasta = documento.to;
            this.isAjuste = documento.rounds;
            this.isRecalcular = false;
            this.arrElegidos = documento.concepts.map(({ kind, movement, code, name, destination }) => ({ kind, movement, code, name, destination }));
            this.arrGrupos = documento.concepts;
            this.numLiquidado = documento.lines_total;
            this.numPagado = documento.value;
            this.strBancoAnterior = [documento.account_number, documento.payer, documento.account].filter((parte) => parte).join(" · ");
            this.objCuenta = null;
            this.strOriginal = this.huellaActual;
            this.reconocerCuenta();
        },

        /** Pone la cuenta guardada: el pago y las cuentas llegan en cualquier orden. No es un cambio del usuario. */
        reconocerCuenta() {
            if (!this.isEditable || this.objDocumento === null || !this.isPorBanco || this.objCuenta !== null || this.huellaActual !== this.strOriginal) {
                return;
            }
            this.objCuenta = this.arrCuentas.find((cuenta) => cuenta.account === this.objDocumento.account && (this.strForma !== "cheque" || cuenta.type === "Corriente")) ?? null;
            this.strOriginal = this.huellaActual;
        },

        // ---------- De dónde sale el dinero ----------

        elegirForma(forma) {
            if (forma === this.strForma) {
                return;
            }
            this.strForma = forma;
            this.strDocumento = "";
            if (forma === "cheque" && this.objCuenta?.type !== "Corriente") {
                this.objCuenta = null;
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

        // ---------- El periodo y lo que se paga ----------

        isPeriodo(periodo) {
            return this.strDesde === periodo.desde && this.strHasta === periodo.hasta;
        },

        elegirPeriodo(periodo) {
            this.strDesde = periodo.desde;
            this.strHasta = periodo.hasta;
        },

        clave(concepto) {
            return [concepto.kind, concepto.movement, concepto.destination].join("-");
        },

        alternar(grupo) {
            const clave = this.clave(grupo);
            this.arrAbiertos = this.arrAbiertos.includes(clave) ? this.arrAbiertos.filter((abierto) => abierto !== clave) : [...this.arrAbiertos, clave];
        },

        abrirConceptos() {
            this.strBuscarConcepto = "";
            this.isModalConceptos = true;
            this.$nextTick(() => this.$refs.buscarConcepto?.focus());
        },

        isElegido(concepto) {
            return this.arrElegidos.some((elegido) => this.clave(elegido) === this.clave(concepto));
        },

        alternarConcepto(concepto) {
            if (this.isElegido(concepto)) {
                this.quitarConcepto(concepto);
                return;
            }
            const { kind, movement, code, name, destination } = concepto;
            this.arrElegidos.push({ kind, movement, code, name, destination });
        },

        quitarConcepto(concepto) {
            this.arrElegidos = this.arrElegidos.filter((elegido) => this.clave(elegido) !== this.clave(concepto));
        },

        // ---------- Lo que calcula el servidor ----------

        datos() {
            return {
                fecha: this.strFecha,
                concepto: this.strConcepto.trim(),
                tercero: this.objTercero?.document ?? "",
                forma: this.strForma,
                cuenta: this.isPorBanco ? this.objCuenta?.account ?? "" : "",
                documento: this.isPorBanco ? this.strDocumento.trim() : "",
                desde: this.strDesde,
                hasta: this.strHasta,
                ajuste: this.isAjuste ? "1" : "",
                recalcular: this.isRecalcular ? "1" : "",
                conceptos: JSON.stringify(this.arrElegidos.map(({ kind, movement, destination }) => ({ tipo: kind, movimiento: movement, destino: destination }))),
            };
        },

        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            const objData = await this.post("liquidar", { ...this.datos(), ...(this.objDocumento ? { pago: this.objDocumento.number } : {}) });
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrGrupos = objData.status ? objData.conceptos : [];
            this.arrYaPagados = objData.status ? objData.ya_pagados : [];
            this.arrAvisos = objData.status ? objData.avisos : [];
            this.numLiquidado = objData.status ? objData.liquidado : 0;
            this.numPagado = objData.status ? objData.pagado : 0;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            if (objData.status) {
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
            }
        },

        // ---------- Guardar y reflejar ----------

        save() {
            // El total que se vio: si lo que se debe cambió, el servidor avisa.
            const datos = { ...this.datos(), total: this.numPagado };
            if (this.isRevisando) {
                this.alerta("Espere a que termine de calcular lo que se debe.", "warning");
                return;
            }
            if (this.objDocumento === null) {
                this.guardarDocumento(datos, this.arrAvisos.join(" ")).then((objData) => objData && this.revisar());
                return;
            }
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (!this.hayCambios || faltantes.length > 0) {
                this.alerta(this.hayCambios ? "Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") + "." : "No hay cambios para guardar.", "warning");
                return;
            }
            this.confirmarYEnviar("¿Está seguro de guardar los cambios?", ["Se vuelve a escribir su comprobante contable.", ...this.arrAvisos].join(" "), "Sí, guardar", "actualizar", { pago: this.objDocumento.number, ...datos });
        },

        reflejar(numero) {
            this.confirmarYEnviar(`¿Está seguro de reflejar el pago ${numero}?`, "Se vuelve a escribir su comprobante contable.", "Sí, reflejar", "reflejar", { pago: numero });
        },

        async confirmarYEnviar(pregunta, texto, boton, ruta, datos) {
            if (this.isLoading) {
                return;
            }
            const result = await Swal.fire({ icon: "question", title: pregunta, text: texto, showCancelButton: true, confirmButtonText: boton, cancelButtonText: "Cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(ruta, datos);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                if (this.isEditable) {
                    this.revisar();
                }
                return;
            }
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            if (this.objDocumento !== null) {
                await this.getDatos(this.objDocumento.number);
            }
        },
    },
});
