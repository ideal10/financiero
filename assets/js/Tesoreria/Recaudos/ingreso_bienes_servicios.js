/**
 * Tesorería > Recaudo de bienes y servicios: Crear, Buscar y Ver. Los datos
 * vienen de IngresoBienesServiciosController (ver
 * docs/es/tesoreria/ingreso-bienes-servicios.md).
 *
 * El IVA, los rubros, el comprobante y los avisos los calcula el servidor en
 * `previsualizar`, con las mismas reglas con que guarda.
 */
import { enMiles, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { documentoComun, montar, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/recaudos/bienes-servicios/";
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const hoy = new Date();

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "recaudo",
        articulo: "el recaudo",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "También se anula su comprobante contable, y la liquidación vuelve a quedar pendiente de recaudo.",
        plural: "recaudos",
        filtros: { liquidacion: "", cuenta: "" },
        sinFechas: ["liquidacion"],
    })],
    data() {
        return {
            isEditable: false,
            arrBancos: [],
            objCaja: null,
            arrRetencionesDisponibles: [],

            objLiquidacion: null,
            strFecha: ymd(hoy),
            strForma: "banco",
            objCuenta: null,
            /** Empieza con el de la liquidación. */
            strConcepto: "",
            /** Las que se agregan en Crear; las de la liquidación no se cambian. */
            arrRetenciones: [],
            strRetencion: "",
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            // Lo que respondió `previsualizar`
            dblIva: 0,
            dblNeto: 0,
            dblRetenido: 0,
            arrRubrosPrevios: [],
            arrComprobante: [],
            arrAvisos: [],
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            /** Por qué la fecha no sigue el orden de los demás documentos. */
            strErrorFecha: "",
            isRevisando: false,
            isRevisado: false,
            intRevision: 0,
            intEsperaRevision: null,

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
        /** Si ya llegaron los ingresos de la liquidación elegida. */
        isLiquidacionLista() {
            return this.objLiquidacion?.lines !== undefined;
        },
        /** Como IngresoRecorder: el mismo día sí se puede, y en Ver se acepta la fecha que ya tenía. */
        isFechaAnterior() {
            return this.objLiquidacion !== null && this.strFecha !== "" && this.strFecha < this.objLiquidacion.date && this.strFecha !== this.objDocumento?.date;
        },
        isConceptoCambiado() {
            return this.objLiquidacion !== null && this.strConcepto.trim() !== "" && this.strConcepto.trim() !== this.objLiquidacion.concept.trim();
        },
        hayCaja() {
            return this.objCaja !== null;
        },
        cuentasFiltradas() {
            const texto = sinTildes(this.strBuscarModal.trim());
            return this.arrBancos.filter((cuenta) => sinTildes([cuenta.name, cuenta.account, cuenta.account_name, cuenta.number].join(" ")).includes(texto));
        },
        arrIngresos() {
            if (this.objLiquidacion !== null) {
                return this.objLiquidacion.lines ?? [];
            }
            // Un recaudo viejo sin liquidación: solo guardó el total de cada ingreso.
            return (this.objDocumento?.lines ?? []).map((linea) => ({ income_code: linea.code, income_name: linea.name, cost_center: linea.cost_center, source: linea.source, value: null, vat: null, total: linea.value }));
        },
        arrRubros() {
            return this.isVistaPrevia && (this.objDocumento === null || this.isRevisado) ? this.arrRubrosPrevios : this.objDocumento.budget;
        },
        /** Si los rubros ya suman en la ejecución de ingresos, o cuándo lo harán. */
        objNotaPresupuesto() {
            if (this.isVistaPrevia) {
                return { isAlerta: false, texto: "Al guardar, estos valores (sin IVA) quedan en la ejecución presupuestal de ingresos, con la fecha del recaudo." };
            }
            if (this.objDocumento.status !== "S") {
                return { isAlerta: true, texto: "El recaudo no está activo: no suma en la ejecución presupuestal de ingresos." };
            }
            if (!this.objDocumento.in_budget) {
                return { isAlerta: true, texto: "Este recaudo no está en la ejecución presupuestal de ingresos." + (this.arrRubros.some((fila) => fila.rubro !== "") ? " Si se puede editar, al guardar un cambio queda en estos rubros." : "") };
            }
            return { isAlerta: false, texto: "Ya se ve en la ejecución presupuestal de ingresos, con la fecha del recaudo. Los valores no llevan IVA." };
        },
        /** Las que no se pueden cambiar: las de la liquidación y, en Ver, también las agregadas. */
        retencionesFijas() {
            return this.objDocumento !== null ? this.objDocumento.withholdings : this.objLiquidacion?.withholdings ?? [];
        },
        retencionesLibres() {
            const usadas = this.arrRetenciones.map((retencion) => retencion.id);
            return this.arrRetencionesDisponibles.filter((retencion) => !usadas.includes(retencion.id));
        },
        objValores() {
            if (this.objDocumento !== null) {
                return this.isVistaPrevia && this.isRevisado
                    ? { valor: this.objLiquidacion.value, iva: this.dblIva, retenciones: this.dblRetenido, neto: this.dblNeto }
                    : { valor: this.objDocumento.value, iva: this.objDocumento.vat_total, retenciones: this.objDocumento.withheld, neto: this.objDocumento.net_value };
            }
            const valor = Number(this.objLiquidacion?.value ?? 0);
            const retenciones = round2(suma(this.retencionesFijas, "value") + this.arrRetenciones.reduce((total, retencion) => total + parseNumber(retencion.value), 0));
            return { valor, iva: this.dblIva, retenciones, neto: round2(valor + this.dblIva - retenciones) };
        },
        textoSinComprobante() {
            if (this.objLiquidacion === null) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            if (this.isRevisando) {
                return "Calculando…";
            }
            return this.strErrorRevision ? "No se puede armar el comprobante: el motivo está en el resumen." : "Elija la cuenta bancaria para ver el comprobante.";
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Liquidación", listo: this.objLiquidacion !== null },
                { nombre: "Cuenta bancaria", listo: this.objCuenta !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
            ];
            if (this.strForma === "caja") {
                lista[1].nombre = "Caja";
            }
            if (this.arrRetenciones.length) {
                lista.push({ nombre: "Retenciones con valor", listo: this.arrRetenciones.every((retencion) => parseNumber(retencion.value) > 0) });
            }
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
            return base_url + "/tesoreria/liquidaciones/bienes-servicios/ver/" + (this.objLiquidacion?.number ?? this.objDocumento.settlement);
        },
        /** Todo lo que cambia los valores, el comprobante o los avisos; el concepto no. */
        paraRevisar() {
            return huella([this.objLiquidacion?.number ?? "", this.strFecha, this.strForma, this.objCuenta?.key ?? "", this.isVistaPrevia, this.retencionesEnviadas()]);
        },
    },
    watch: {
        paraRevisar() {
            clearTimeout(this.intEsperaRevision);
            // Una respuesta que venga en camino ya no sirve.
            this.intRevision++;
            if (this.objLiquidacion !== null && this.isVistaPrevia) {
                this.isRevisando = true;
                this.intEsperaRevision = setTimeout(() => this.revisar(), 300);
                return;
            }
            this.isRevisando = false;
            this.isRevisado = false;
            this.strErrorRevision = "";
            this.arrAvisos = [];
            this.isPeriodoAbierto = true;
            this.strErrorFecha = "";
        },
        dblIva() {
            this.recalcularRetenciones();
        },
        /** Al cambiar de estado (se anuló) cambian los botones y el formulario: se carga la página otra vez. */
        objDocumento(nuevo, anterior) {
            if (anterior !== null && nuevo.status !== anterior.status) {
                permitirSalida();
                setTimeout(() => window.location.reload(), 1500);
                return;
            }
            this.objLiquidacion = nuevo.settlement_data;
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
            this.cargarDatosIniciales();
        }
    },
    methods: {
        suma,

        iniciarCrear() {
            this.cargarDatosIniciales();
        },

        async cargarDatosIniciales() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrBancos = objData.bancos;
            this.objCaja = objData.caja;
            this.arrRetencionesDisponibles = [...objData.retenciones].sort((a, b) => a.code.localeCompare(b.code, "es", { numeric: true }));
        },

        textoCuenta(cuenta) {
            return cuenta?.account ? [cuenta.number, cuenta.name, "cuenta contable " + cuenta.account].filter((parte) => parte).join(" · ") : "—";
        },

        retencionesEnviadas() {
            return this.arrRetenciones.map((retencion) => ({ id: retencion.id, percentage: retencion.percentage || "0", value: parseNumber(retencion.value) }));
        },

        datos() {
            return {
                fecha: this.strFecha,
                liquidacion: this.objLiquidacion?.number ?? "",
                forma: this.strForma,
                cuenta: this.objCuenta?.key ?? "",
                concepto: this.strConcepto,
                retenciones: JSON.stringify(this.retencionesEnviadas()),
            };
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
            this.isRevisado = objData.status;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.arrAvisos = objData.status ? objData.avisos : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            if (objData.status) {
                this.objLiquidacion = objData.liquidacion;
                this.dblIva = objData.iva;
                this.dblNeto = objData.neto;
                this.dblRetenido = suma(objData.retenciones, "value");
                this.arrRubrosPrevios = objData.rubros;
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
                this.strErrorFecha = objData.fecha_error;
            }
        },

        // ---------- Retenciones ----------

        baseRetencion(retencion) {
            return retencion.on_vat ? this.dblIva : Number(this.objLiquidacion?.value ?? 0);
        },

        valorCalculado(retencion) {
            const valor = round2(this.baseRetencion(retencion) * parseNumber(retencion.percentage) / 100);
            return valor > 0 ? this.$formatNumber(valor) : "";
        },

        agregarRetencion() {
            const elegida = this.arrRetencionesDisponibles.find((retencion) => retencion.id === this.strRetencion);
            this.strRetencion = "";
            if (elegida) {
                this.arrRetenciones.push({ ...elegida, value: this.valorCalculado(elegida), isManual: false });
            }
        },

        cambiarPorcentaje(retencion, evento) {
            const [entero, ...decimales] = evento.target.value.replace(/[^\d.]/g, "").split(".");
            retencion.percentage = evento.target.value = decimales.length ? entero + "." + decimales.join("").slice(0, 2) : entero;
            retencion.isManual = false;
            retencion.value = this.valorCalculado(retencion);
        },

        cambiarValor(retencion, evento) {
            retencion.value = enMiles(evento);
            retencion.isManual = true;
        },

        /** Las que se escribieron a mano se respetan. */
        recalcularRetenciones() {
            this.arrRetenciones.filter((retencion) => !retencion.isManual).forEach((retencion) => {
                retencion.value = this.valorCalculado(retencion);
            });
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

        /** Las retenciones agregadas eran de la otra liquidación; la cuenta se conserva. */
        elegirLiquidacion(fila) {
            this.strModal = "";
            if (fila.number === this.objLiquidacion?.number) {
                return;
            }
            const { number, date, concept, third_party, third_party_name, value } = fila;
            this.objLiquidacion = { number, date, concept, third_party, third_party_name, value };
            this.strConcepto = concept;
            this.arrRetenciones = [];
            this.dblIva = 0;
            this.strLetras = "";
            this.arrRubrosPrevios = [];
            this.arrComprobante = [];
        },

        elegirCuenta(cuenta) {
            this.strModal = "";
            this.objCuenta = cuenta;
        },

        elegirForma(forma) {
            if (forma === this.strForma) {
                return;
            }
            this.strForma = forma;
            this.objCuenta = forma === "caja" ? this.objCaja : null;
        },

        // ---------- Guardar ----------

        async save() {
            if (this.isRevisando) {
                this.alerta("Espere a que se calcule el comprobante.", "warning");
                return;
            }
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datos(), this.arrAvisos.join(" "));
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
            const result = await Swal.fire({ icon: "question", title: "¿Está seguro de guardar los cambios?", text: this.arrAvisos.join(" "), showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("actualizar", { recaudo: this.objDocumento.number, ...this.datos() });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            await this.getDatos(this.objDocumento.number);
        },

        /** El PDF se abre por su dirección, no con un formulario. */
        pdf() {
            if (this.objDocumento) {
                window.open(urlBase + "pdf/" + this.objDocumento.number, "_blank");
            }
        },
    },
});
