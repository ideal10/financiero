/**
 * Tesorería > Recaudo de ingresos internos y Recaudo de transferencia (la
 * dirección dice cuál): Crear, Buscar y Ver; y las mismas Buscar y Ver en Contabilidad > Herramientas > Reflejar documentos. Los datos
 * vienen de RecaudoIngresoController y ReflejarRecaudoIngresoController (ver
 * docs/es/tesoreria/recaudo-ingresos-internos.md y
 * docs/es/tesoreria/recaudo-transferencia.md).
 *
 * Los rubros, el comprobante y los avisos los calcula el servidor en
 * `previsualizar`, con las mismas reglas con que guarda.
 */
import { round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { documentoComun, montar, ymd } from "../documento_comun.js";
import { ventanaCuentas } from "../cuentas_bancarias.js";

const isReflejar = window.location.href.includes("/contabilidad/herramientas/");
const origen = window.location.pathname.includes("transferencia/") ? "transferencia" : "ingresos-internos";
const urlBase = base_url + (isReflejar ? `/contabilidad/herramientas/comprobante-${origen}/` : `/tesoreria/recaudos/${origen}/`);
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const hoy = new Date();

montar({
    mixins: [ventanaCuentas, documentoComun({
        urlBase,
        parametro: "recaudo",
        articulo: "el recaudo",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "También se anula su comprobante contable, sale de la ejecución de ingresos y la liquidación vuelve a quedar pendiente de recaudo.",
        plural: "recaudos",
        filtros: { liquidacion: "", cuenta: "" },
        sinFechas: ["liquidacion"],
    })],
    data() {
        return {
            isEditable: false,
            objCuentas: { bancos: [], medios: [], caja: null },

            objLiquidacion: null,
            strFecha: ymd(hoy),
            strForma: "banco",
            objCuenta: null,
            /** Empieza con el de la liquidación. */
            strConcepto: "",
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            // Lo que respondió `previsualizar`
            arrPresupuesto: [],
            arrComprobante: [],
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            /** Por qué la fecha no sigue el orden de los demás documentos. */
            strErrorFecha: "",
            isRevisando: false,
            intRevision: 0,

            strModal: "",
            strBuscarModal: "",
            arrModal: [],
            intTotalModal: 0,
            intPaginaModal: 1,
            intPaginasModal: 1,
        };
    },
    computed: {
        huellaActual() {
            return huella([this.strFecha, this.strForma, this.objCuenta?.key ?? "", this.strConcepto.trim()]);
        },
        hayCambios() {
            return this.objDocumento === null ? this.objLiquidacion !== null : this.isEditable && this.huellaActual !== this.strOriginal;
        },
        /** En Ver, sin cambios se muestra lo guardado. */
        isVistaPrevia() {
            return this.objDocumento === null || this.hayCambios;
        },
        /** Si ya se sabe en qué se recauda la liquidación elegida. */
        isLiquidacionLista() {
            return typeof this.objLiquidacion?.in_medium === "boolean";
        },
        isEnMedio() {
            return this.objLiquidacion?.in_medium === true;
        },
        /** Como RecaudoRecorder: el mismo día sí se puede, y en Ver se acepta la fecha que ya tenía. */
        isFechaAnterior() {
            return this.objLiquidacion !== null && this.strFecha !== "" && this.strFecha < this.objLiquidacion.date && this.strFecha !== this.objDocumento?.date;
        },
        isConceptoCambiado() {
            return this.objLiquidacion !== null && this.strConcepto.trim() !== "" && this.strConcepto.trim().toUpperCase() !== this.objLiquidacion.concept.trim().toUpperCase();
        },
        hayCaja() {
            return this.objCuentas.caja !== null && this.isLiquidacionLista && !this.isEnMedio;
        },
        nombreCuenta() {
            return this.isEnMedio ? "Medio de pago" : "Cuenta bancaria";
        },
        mediosFiltrados() {
            const texto = sinTildes(this.strBuscarModal.trim());
            return this.objCuentas.medios.filter((medio) => sinTildes([medio.name, medio.account, medio.account_name, medio.number].join(" ")).includes(texto));
        },
        arrRubros() {
            return this.isVistaPrevia ? this.arrPresupuesto : this.objDocumento.budget;
        },
        strAvisoEjecucion() {
            if (this.isVistaPrevia) {
                if (this.isRevisando) {
                    return "Calculando…";
                }
                if (this.arrRubros.length) {
                    return `Al guardar, el recaudo se verá en estos rubros de la ejecución de ingresos de ${this.strFecha.split("-")[0]}.`;
                }
                return this.strErrorRevision ? "No se pueden calcular los rubros: el motivo está en el resumen." : "Estos ingresos no afectan el presupuesto: no se verán en la ejecución de ingresos.";
            }
            if (this.objDocumento.status !== "S") {
                return `El recaudo está ${this.objDocumento.status_label.toLowerCase()}: no cuenta en la ejecución de ingresos.`;
            }
            return this.arrRubros.length ? `Se ve en estos rubros de la ejecución de ingresos de ${this.objDocumento.fiscal_year}.` : "Estos ingresos no afectan el presupuesto: no se ven en la ejecución de ingresos.";
        },
        textoSinComprobante() {
            if (this.objLiquidacion === null) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            if (this.isRevisando) {
                return "Calculando…";
            }
            if (this.strErrorRevision) {
                return "No se puede armar el comprobante: el motivo está en el resumen.";
            }
            return `Elija ${this.isEnMedio ? "el medio de pago" : "la cuenta bancaria"} para ver el comprobante.`;
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Liquidación", listo: this.objLiquidacion !== null },
                { nombre: this.nombreCuenta, listo: this.objCuenta !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
            ];
            if (this.isFechaAnterior) {
                lista.push({ nombre: "Fecha desde la de la liquidación (" + this.fechaCorta(this.objLiquidacion.date) + ")", listo: false });
            }
            if (this.strErrorFecha !== "") {
                lista.push({ nombre: "Fecha en el orden de los demás documentos", listo: false });
            }
            if (this.strFecha !== "" && !this.isPeriodoAbierto) {
                lista.push({ nombre: "Fecha en un periodo que usted tenga abierto", listo: false });
            }
            if (this.strErrorRevision !== "") {
                lista.push({ nombre: "Corregir lo que dice el aviso", listo: false });
            }
            return lista;
        },
        urlLiquidacion() {
            return `${base_url}/tesoreria/liquidaciones/${origen}/ver/${this.objLiquidacion.number}`;
        },
        /** Todo lo que cambia los rubros, el comprobante o los avisos; el concepto no. */
        paraRevisar() {
            return huella([this.objLiquidacion?.number ?? "", this.strFecha, this.strForma, this.objCuenta?.key ?? "", this.isVistaPrevia]);
        },
    },
    watch: {
        paraRevisar() {
            if (this.objLiquidacion !== null && this.isVistaPrevia) {
                this.revisar();
            } else {
                // Una respuesta que venga en camino ya no sirve.
                this.intRevision++;
                this.isRevisando = false;
                this.strErrorRevision = "";
                this.isPeriodoAbierto = true;
                this.strErrorFecha = "";
            }
        },
        /** Al cambiar de estado (se anuló) cambian los botones y el formulario: se carga la página otra vez. */
        objDocumento(nuevo, anterior) {
            if (anterior !== null && nuevo.status !== anterior.status) {
                permitirSalida();
                setTimeout(() => window.location.reload(), 1500);
                return;
            }
            this.objLiquidacion = nuevo.settlement;
            this.strFecha = nuevo.date;
            this.strForma = nuevo.form;
            this.objCuenta = nuevo.collected_in;
            this.strConcepto = nuevo.concept;
            this.strOriginal = this.huellaActual;
        },
    },
    mounted() {
        this.isEditable = this.$refs.editable?.value === "1";
        if (this.isEditable) {
            protegerSalida(() => this.hayCambios);
            this.cargarCuentas();
        }
    },
    methods: {
        suma: (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0)),

        iniciarCrear() {
            this.cargarCuentas();
        },

        async cargarCuentas() {
            const objData = await this.post("cuentas");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objCuentas = objData.cuentas;
            this.arrCuentas = objData.cuentas.bancos;
        },

        textoCuenta(cuenta) {
            return cuenta ? [cuenta.number, cuenta.name, "cuenta contable " + cuenta.account].filter((parte) => parte).join(" · ") : "—";
        },

        datos() {
            return { fecha: this.strFecha, liquidacion: this.objLiquidacion?.number ?? "", forma: this.strForma, cuenta: this.objCuenta?.key ?? "", concepto: this.strConcepto };
        },

        /** Trae la liquidación, los rubros y el comprobante de lo que hay en pantalla. */
        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            const objData = this.strFecha === ""
                ? { status: false, msg: "Escriba la fecha." }
                : await this.post("previsualizar", { ...this.datos(), recaudo: this.objDocumento?.number ?? "" });
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrPresupuesto = objData.status ? objData.presupuesto : [];
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            if (objData.status) {
                this.objLiquidacion = objData.liquidacion;
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
                this.strErrorFecha = objData.fecha_error;
            }
        },

        // ---------- Buscadores ----------

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.$nextTick(() => this.$refs.buscarModal?.focus());
        },

        abrirLiquidaciones() {
            this.abrirModal("liquidaciones");
            this.buscarLiquidaciones(1);
        },

        async buscarLiquidaciones(pagina) {
            this.isLoading = true;
            const objData = await this.post("liquidaciones", { texto: this.strBuscarModal, pagina });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrModal = objData.data;
            this.intTotalModal = objData.total;
            this.intPaginaModal = pagina;
            this.intPaginasModal = objData.paginas;
        },

        /** Otra liquidación puede recaudarse en otra clase de cuenta: se elige de nuevo. */
        elegirLiquidacion(fila) {
            this.strModal = "";
            if (fila.number === this.objLiquidacion?.number) {
                return;
            }
            this.objLiquidacion = { ...fila, total: fila.value, lines: [], in_medium: null };
            this.strForma = "banco";
            this.objCuenta = null;
            this.strConcepto = fila.concept;
            this.arrPresupuesto = [];
            this.arrComprobante = [];
        },

        abrirCuentas() {
            if (!this.isLiquidacionLista) {
                this.alerta("Elija primero la liquidación.", "warning");
                return;
            }
            if (this.isEnMedio) {
                this.abrirModal("medios");
                return;
            }
            this.mostrarCuentas();
        },

        elegirCuenta(cuenta) {
            this.strModal = "";
            this.isModalCuentas = false;
            this.objCuenta = cuenta;
        },

        elegirForma(forma) {
            if (forma === this.strForma) {
                return;
            }
            this.strForma = forma;
            this.objCuenta = forma === "caja" ? this.objCuentas.caja : null;
        },

        // ---------- Guardar y reflejar ----------

        async save() {
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datos());
                return;
            }
            if (this.isLoading) {
                return;
            }
            if (!this.hayCambios) {
                this.alerta("No hay cambios para guardar.", "warning");
                return;
            }
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (faltantes.length > 0) {
                this.alerta("Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") + ".", "warning");
                return;
            }
            await this.confirmarYEnviar("¿Está seguro de guardar los cambios?", "Sí, guardar", "actualizar", { recaudo: this.objDocumento.number, ...this.datos() });
        },

        async reflejar(numero) {
            await this.confirmarYEnviar(`¿Está seguro de reflejar el recaudo ${numero}?`, "Sí, reflejar", "reflejar", { recaudo: numero });
        },

        async confirmarYEnviar(pregunta, boton, metodo, datos) {
            const result = await Swal.fire({ icon: "question", title: pregunta, showCancelButton: true, confirmButtonText: boton, cancelButtonText: "Cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post(metodo, datos);
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            if (this.objDocumento !== null) {
                await this.getDatos(this.objDocumento.number);
            }
        },

        /** El PDF se abre por su dirección, no con un formulario. */
        pdf() {
            if (this.objDocumento) {
                window.open(urlBase + "pdf/" + this.objDocumento.number, "_blank");
            }
        },
    },
});
