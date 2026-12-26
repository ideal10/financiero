/**
 * Tesorería > Liquidación de ingresos internos y Liquidación recaudo
 * transferencia (la dirección dice cuál): Crear, Buscar y Ver; y las
 * mismas Buscar y Ver en Contabilidad > Herramientas > Reflejar documentos.
 * Los datos vienen de LiquidacionIngresoController y
 * ReflejarLiquidacionIngresoController (ver
 * docs/es/tesoreria/liquidacion-ingresos-internos.md y
 * docs/es/tesoreria/liquidacion-transferencia.md).
 *
 * El comprobante, los avisos y el total en letras los calcula el servidor en
 * `previsualizar`, con las mismas reglas con que guarda.
 */
import { enMiles, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { claseLiquidacion, CREAR, documentoComun, montar, VER, ymd } from "../documento_comun.js";

const isReflejar = window.location.href.includes("/contabilidad/herramientas/");
const isTransferencia = window.location.pathname.includes("transferencia/");
const origen = isTransferencia ? "transferencia" : "ingresos-internos";
const urlBase = base_url + (isReflejar ? `/contabilidad/herramientas/liquidacion-${origen}/` : `/tesoreria/liquidaciones/${origen}/`);
const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
/** Los ingresos y secciones sin pasar por fetch, para que cargando.js no tape la pantalla cada vez que se vuelve a la pestaña. */
const leerIngresos = () => new Promise((resolve) => {
    const peticion = new XMLHttpRequest();
    peticion.open("POST", urlBase + "datos-iniciales");
    peticion.responseType = "json";
    peticion.onload = () => resolve(peticion.response ?? { status: false });
    peticion.onerror = () => resolve({ status: false });
    peticion.send();
});
const hoy = new Date();

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "liquidacion",
        articulo: "la liquidación",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "También se anula su comprobante contable.",
        plural: "liquidaciones",
    })],
    data() {
        return {
            isEditable: false,
            arrCatalogo: [],
            arrSecciones: [],

            objTercero: null,
            strFecha: ymd(hoy),
            strCausacion: "",
            /** Si la eligió la persona: entonces los ingresos ya no la cambian, solo se avisa. */
            isCausacionElegida: false,

            /** Los ingresos usados cuya parametrización cambió con el formulario abierto. */
            arrParametrosCambiados: [],
            isRevisandoParametros: false,
            /** En Ver: hay que volver a guardar para que el comprobante quede con los parámetros nuevos. */
            isParametrosActualizados: false,
            strMedioPago: "",
            strConcepto: "",

            // El ingreso que se está agregando
            objIngreso: null,
            strFuente: "",
            strSeccion: "",
            strValor: "",

            arrIngresos: [],
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            // Lo que respondió `previsualizar`
            arrComprobante: [],
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            /** Por qué la fecha no sigue el orden de los demás documentos. */
            strErrorFecha: "",
            isRevisando: false,
            intRevision: 0,
            intEsperaRevision: null,

            urlTerceros: urlBase + "terceros",
            strModal: "",
            strBuscarModal: "",
            objFiltroIngreso: { tipo: "", causacion: "" },
        };
    },
    computed: {
        lineasEnviadas() {
            return this.arrIngresos.map((linea) => ({ ingreso: linea.income, seccion: linea.section, fuente: linea.source, valor: linea.value }));
        },
        huellaActual() {
            return huella([this.objTercero?.document ?? "", this.strFecha, this.strCausacion, this.strMedioPago, this.strConcepto.trim(), this.lineasEnviadas]);
        },
        isAgregando() {
            return this.objIngreso !== null || this.strValor !== "";
        },
        /** En Crear, la fecha y las opciones no cuentan: no son trabajo que se pierda. */
        hayCambios() {
            if (this.objDocumento !== null) {
                return this.isEditable && (this.isAgregando || this.isParametrosActualizados || this.huellaActual !== this.strOriginal);
            }
            return this.objTercero !== null || this.strConcepto.trim() !== "" || this.isAgregando || this.arrIngresos.length > 0;
        },
        /** En Ver, sin cambios se muestra el comprobante guardado. */
        isVistaPrevia() {
            return this.objDocumento === null || this.hayCambios;
        },
        total() {
            return suma(this.arrIngresos, "value");
        },
        isCompuesto() {
            return this.objIngreso?.type === "C" && this.objIngreso.sources.length > 0;
        },
        fuentesIngreso() {
            return this.objIngreso === null || this.objIngreso.type === "C" ? [] : this.objIngreso.sources;
        },
        textoFuente() {
            if (this.objIngreso === null) {
                return "Elija primero el ingreso";
            }
            if (this.isCompuesto) {
                return "Las de la parametrización";
            }
            return this.fuentesIngreso.length ? "Seleccione" : "El ingreso no tiene fuentes";
        },
        textoSinComprobante() {
            if (this.strCausacion === "") {
                return "Elija si lleva causación contable.";
            }
            if (this.strCausacion === "2") {
                return "Sin causación contable no se genera comprobante, y el concepto lo dirá.";
            }
            if (!this.arrIngresos.length) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            if (this.isRevisando) {
                return "Calculando…";
            }
            return this.strErrorRevision ? "No se puede armar el comprobante: el motivo está en el resumen." : "Ninguno de los ingresos se contabiliza: se guarda sin comprobante.";
        },
        /** Lo que hace falta para guardar; LiquidacionForm y LiquidacionRecorder lo revisan otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Tercero", listo: this.objTercero !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Causación contable", listo: this.strCausacion !== "" },
                { nombre: "Medio de pago", listo: this.strMedioPago !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
                { nombre: "Al menos un ingreso", listo: this.arrIngresos.length > 0 },
            ];
            if (this.strErrorFecha !== "") {
                lista.push({ nombre: "Fecha en el orden de los demás documentos", listo: false });
            }
            if (this.strFecha !== "" && !this.isPeriodoAbierto) {
                lista.push({ nombre: "Fecha en un periodo que usted tenga abierto", listo: false });
            }
            if (this.arrIngresos.length && this.strErrorRevision !== "") {
                lista.push({ nombre: "Corregir lo que dice el aviso", listo: false });
            }
            if (this.arrParametrosCambiados.length) {
                lista.push({ nombre: "Actualizar los parámetros que cambiaron", listo: false });
            }
            return lista;
        },
        /** Todo lo que cambia el comprobante o los avisos. */
        paraRevisar() {
            return huella([this.strFecha, this.strCausacion, this.objTercero?.document ?? "", this.lineasEnviadas]);
        },
        codigosAgregados() {
            return this.arrIngresos.map((linea) => linea.income);
        },
        /** Los ingresos de la liquidación, con el que se está agregando, como están parametrizados. */
        ingresosUsados() {
            return this.arrCatalogo.filter((ingreso) => this.codigosAgregados.includes(ingreso.code) || ingreso.code === this.objIngreso?.code);
        },
        /** La causación que piden los ingresos: Sí ("1") con uno que se contabilice; vacía si no hay ingresos. */
        causacionParametrizada() {
            if (!this.ingresosUsados.length) {
                return "";
            }
            return this.ingresosUsados.some((ingreso) => ingreso.accounted) ? "1" : "2";
        },
        /** En qué se aparta la causación elegida de la parametrización de los ingresos, y qué pasa al guardar así. */
        strAvisoCausacion() {
            const isCausada = this.strCausacion === "1";
            const distintos = this.strCausacion === "" ? [] : this.ingresosUsados.filter((ingreso) => ingreso.accounted !== isCausada);
            if (!distintos.length) {
                return "";
            }
            const codigos = distintos.map((ingreso) => ingreso.code).join(", ");
            const sujeto = distintos.length === 1 ? `El ingreso ${codigos} está parametrizado` : `Los ingresos ${codigos} están parametrizados`;
            return isCausada
                ? `${sujeto} sin causación contable y aquí dice Sí: no ${distintos.length === 1 ? "tendrá" : "tendrán"} cuentas en el comprobante.`
                : `${sujeto} con causación contable y aquí dice No: la liquidación se guardará sin comprobante.`;
        },
        /** El presupuesto lo escribe el recaudo, no la liquidación: hasta entonces no está en la ejecución. */
        strAvisoEjecucion() {
            const lineas = this.objDocumento !== null && !this.isEditable ? this.objDocumento.lines : this.arrIngresos;
            if (this.objDocumento !== null && ["N", "R"].includes(this.objDocumento.status)) {
                return "";
            }
            if (lineas.length && !lineas.some((linea) => linea.rubro)) {
                return "Estos ingresos no afectan el presupuesto: no se verán en la ejecución de ingresos.";
            }
            if (this.objDocumento?.collection) {
                return `Ya se ve en la ejecución presupuestal de ingresos, con el recaudo ${this.objDocumento.collection}.`;
            }
            return `La liquidación no se ve en la ejecución presupuestal de ingresos: se reflejará en estos rubros solo cuando se haga su recaudo de ${isTransferencia ? "transferencia" : "ingresos internos"}.`;
        },
        ingresosFiltrados() {
            const texto = sinTildes(this.strBuscarModal.trim());
            const { tipo, causacion } = this.objFiltroIngreso;
            return this.arrCatalogo.filter((ingreso) => (tipo === "" || (ingreso.type === "C") === (tipo === "C"))
                && (causacion === "" || ingreso.accounted === (causacion === "1"))
                && sinTildes([ingreso.code, ingreso.name, ...ingreso.sources.flatMap((fuente) => [...this.codigosPosibles(fuente), fuente.rubro_name, fuente.code, fuente.name])].join(" ")).includes(texto));
        },
        hayFiltrosIngreso() {
            return this.strBuscarModal !== "" || this.objFiltroIngreso.tipo !== "" || this.objFiltroIngreso.causacion !== "";
        },
        urlRecaudo() {
            return `${base_url}/tesoreria/recaudos/${origen}/ver/${this.objDocumento.collection}`;
        },
    },
    watch: {
        /** Los ingresos proponen la causación mientras la persona no la elija. */
        causacionParametrizada(nueva) {
            if (nueva !== "" && !this.isCausacionElegida) {
                this.strCausacion = nueva;
            }
        },
        paraRevisar() {
            if (Number(this.$refs.pageType.value) === VER && !this.isEditable) {
                return;
            }
            clearTimeout(this.intEsperaRevision);
            this.isRevisando = true;
            this.intEsperaRevision = setTimeout(() => this.revisar(), 350);
        },
        /** Al cambiar de estado (se anuló) cambian los botones y el formulario: se carga la página otra vez. */
        objDocumento(nuevo, anterior) {
            if (anterior !== null && nuevo.status !== anterior.status) {
                permitirSalida();
                setTimeout(() => window.location.reload(), 1500);
                return;
            }
            if (this.isEditable) {
                this.llenarFormulario(nuevo);
            }
        },
    },
    mounted() {
        this.isEditable = this.$refs.editable?.value === "1";
        if (this.isEditable) {
            protegerSalida(() => this.hayCambios);
            this.cargarCatalogos();
        }
        if (this.isEditable || Number(this.$refs.pageType.value) === CREAR) {
            window.addEventListener("focus", () => this.revisarParametros());
        }
    },
    methods: {
        claseEstado: claseLiquidacion,

        enMiles,
        suma,

        iniciarCrear() {
            this.cargarCatalogos();
            // Para decir desde el comienzo si la fecha de hoy sirve.
            this.revisar();
        },

        async cargarCatalogos() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCatalogo = objData.ingresos;
            this.arrSecciones = objData.secciones;
            if (this.arrSecciones.length === 1) {
                this.strSeccion = this.arrSecciones[0].code;
            }
        },

        llenarFormulario(documento) {
            this.objTercero = documento.third_party === "" ? null : { document: documento.third_party, name: documento.third_party_name };
            this.strFecha = documento.date;
            this.strCausacion = documento.accounted ? "1" : "2";
            this.isCausacionElegida = true;
            this.isParametrosActualizados = false;
            this.strMedioPago = documento.payment;
            this.strConcepto = documento.concept;
            this.arrIngresos = documento.lines.map((linea) => ({ ...linea }));
            this.limpiarIngreso();
            this.strOriginal = this.huellaActual;
        },

        // ---------- Lo que calcula el servidor ----------

        datos() {
            return {
                fecha: this.strFecha,
                tercero: this.objTercero?.document ?? "",
                causacion: this.strCausacion,
                mediopago: this.strMedioPago,
                concepto: this.strConcepto,
                lineas: JSON.stringify(this.lineasEnviadas),
            };
        },

        /** Trae el comprobante y los avisos de lo que hay en pantalla. */
        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            // Sin elegir la causación se revisa como si no la llevara; el medio de pago no cambia el comprobante.
            const objData = this.strFecha === ""
                ? { status: false, msg: "Escriba la fecha." }
                : await this.post("previsualizar", { ...this.datos(), liquidacion: this.objDocumento?.number ?? "", causacion: this.strCausacion || "2", mediopago: this.strMedioPago || "CSF" });
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.strErrorRevision = objData.status ? objData.comprobante_error : objData.msg;
            if (objData.status) {
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
                this.strErrorFecha = objData.fecha_error;
            }
        },

        // ---------- Parámetros de los ingresos ----------

        urlParametros(codigo) {
            return base_url + "/tesoreria/ingresos/otros-tributos/editar/" + encodeURIComponent(codigo);
        },

        /**
         * Al volver a la pestaña trae los ingresos otra vez. Los que no usa la
         * liquidación se actualizan solos; los que usa y cambiaron se avisan,
         * porque pueden cambiar sus líneas (actualizarParametros()).
         */
        async revisarParametros() {
            if (!this.arrCatalogo.length || this.isRevisandoParametros) {
                return;
            }
            this.isRevisandoParametros = true;
            const objData = await leerIngresos();
            this.isRevisandoParametros = false;
            if (!objData.status) {
                return;
            }
            const nuevos = new Map(objData.ingresos.map((ingreso) => [ingreso.code, ingreso]));
            const cambiados = this.ingresosUsados.filter((viejo) => nuevos.get(viejo.code)?.fingerprint !== viejo.fingerprint);
            this.arrParametrosCambiados = cambiados.map((viejo) => {
                const nuevo = nuevos.get(viejo.code) ?? null;
                return { code: viejo.code, name: viejo.name, nuevo, detalle: this.detalleCambio(viejo, nuevo) };
            });
            const pendientes = new Map(cambiados.map((viejo) => [viejo.code, viejo]));
            this.arrCatalogo = [
                ...objData.ingresos.map((ingreso) => pendientes.get(ingreso.code) ?? ingreso),
                ...cambiados.filter((viejo) => !nuevos.has(viejo.code)),
            ];
            this.arrSecciones = objData.secciones;
        },

        detalleCambio(viejo, nuevo) {
            if (nuevo === null) {
                return "ya no está activo";
            }
            const reparto = (ingreso) => huella(ingreso.sources.map((fuente) => [fuente.code, fuente.percentage, fuente.section, fuente.rubro]));
            const siNo = (valor) => (valor ? "Sí" : "No");
            return [
                [viejo.name !== nuevo.name, `el nombre ahora es ${nuevo.name}`],
                [viejo.accounted !== nuevo.accounted, `la causación contable pasó de ${siNo(viejo.accounted)} a ${siNo(nuevo.accounted)}`],
                [viejo.usable !== nuevo.usable, nuevo.usable ? "quedó completa" : "quedó incompleta"],
                [viejo.type !== nuevo.type || reparto(viejo) !== reparto(nuevo), "cambió el rubro, la fuente o el reparto"],
            ].filter(([isCambio]) => isCambio).map(([, texto]) => texto).join("; ") || "cambiaron sus cuentas u otros parámetros";
        },

        /**
         * Pasa los ingresos cambiados a su parametrización nueva, con el mismo
         * valor y sección. Los que ya no se pueden liquidar igual salen de la
         * lista y se dice cuáles.
         */
        actualizarParametros() {
            const cambiados = new Map(this.arrParametrosCambiados.map(({ code, nuevo }) => [code, nuevo]));
            const retirados = [];
            const anteriores = new Map(this.arrCatalogo.map((ingreso) => [ingreso.code, ingreso]));
            const hechos = new Set();
            const lineas = this.arrIngresos.flatMap((linea) => {
                if (!cambiados.has(linea.income)) {
                    return [linea];
                }
                const nuevo = cambiados.get(linea.income);
                const reparto = (ingreso) => huella([ingreso.type, ingreso.sources.map((fuente) => [fuente.code, fuente.percentage, fuente.section])]);
                const isCompuesto = nuevo?.type === "C" && nuevo.sources.length > 0;
                if (nuevo?.usable && (isCompuesto || anteriores.get(linea.income).type === "C") && reparto(nuevo) !== reparto(anteriores.get(linea.income))) {
                    // Cambió el reparto: el valor completo del ingreso se reparte de nuevo, una sola vez.
                    if (hechos.has(linea.income)) {
                        return [];
                    }
                    hechos.add(linea.income);
                    const total = suma(this.arrIngresos.filter((otra) => otra.income === linea.income), "value");
                    if (isCompuesto || nuevo.sources.length <= 1) {
                        return this.lineasDe(nuevo, nuevo.sources[0], linea.section, total);
                    }
                    retirados.push(`${linea.income} por $${this.$formatNumber(total)}`);
                    return [];
                }
                const fuente = nuevo?.sources.find((item) => item.code === linea.source && (!isCompuesto || !item.section || item.section === linea.section))
                    ?? (!isCompuesto && nuevo?.sources.length === 1 ? nuevo.sources[0] : undefined);
                if (!nuevo?.usable || (!fuente && nuevo.sources.length > 0)) {
                    retirados.push(`${linea.income} por $${this.$formatNumber(linea.value)}`);
                    return [];
                }
                return [{ ...linea, income_name: nuevo.name, source: fuente?.code ?? "", source_name: fuente?.name ?? "", rubro: fuente?.rubro ?? "", rubro_name: fuente?.rubro_name ?? "" }];
            });
            if (this.objIngreso !== null && cambiados.has(this.objIngreso.code)) {
                const nuevo = cambiados.get(this.objIngreso.code);
                if (nuevo?.usable) {
                    this.objIngreso = nuevo;
                    if (!this.fuentesIngreso.some((fuente) => fuente.code === this.strFuente)) {
                        this.strFuente = this.fuentesIngreso.length === 1 ? this.fuentesIngreso[0].code : "";
                    }
                } else {
                    retirados.push(this.objIngreso.code);
                    this.limpiarIngreso();
                }
            }
            this.arrCatalogo = this.arrCatalogo.map((ingreso) => (cambiados.has(ingreso.code) ? cambiados.get(ingreso.code) : ingreso)).filter(Boolean);
            this.arrIngresos = lineas;
            this.arrParametrosCambiados = [];
            this.isParametrosActualizados = true;
            // Las cuentas pueden cambiar aunque las líneas queden iguales.
            this.revisar();
            if (retirados.length) {
                this.alerta(`Con los parámetros nuevos no se puede conservar: ${retirados.join(", ")}. Se quitó de la lista; escójalo otra vez si aún va en la liquidación.`, "warning");
                return;
            }
            Swal.fire({ icon: "success", title: "Parámetros actualizados", showConfirmButton: false, timer: 1500 });
        },

        // ---------- Rubros ----------

        /** Pone la sección y el medio de pago en el código que armó RubroLiquidacion; lo que falta por elegir se dice. */
        codigoRubro(rubro, seccion, medio) {
            return rubro.replace("{seccion}", seccion || "Sección").replace("{medio}", medio || "CSF/SSF");
        },

        /** El rubro con cada sección y medio de pago, para encontrarlo completo aunque todavía no se hayan escogido. */
        codigosPosibles(fuente) {
            const secciones = fuente.section ? [fuente.section] : this.arrSecciones.map((seccion) => seccion.code);
            return ["CSF", "SSF"].flatMap((medio) => (secciones.length ? secciones : [""]).map((seccion) => this.codigoRubro(fuente.rubro, seccion, medio)));
        },

        rubrosDe(ingreso) {
            return ingreso.sources.filter((fuente) => fuente.rubro !== "");
        },

        // ---------- Ingresos ----------

        /** Volver a lo parametrizado deja otra vez que los ingresos la propongan. */
        elegirCausacion(causacion) {
            this.strCausacion = causacion;
            this.isCausacionElegida = causacion !== this.causacionParametrizada;
        },

        limpiarIngreso() {
            this.objIngreso = null;
            this.strFuente = "";
            this.strValor = "";
        },

        /** Las líneas de un ingreso: la suya, o una por cada una de las del compuesto, que reparten el valor. */
        lineasDe(ingreso, fuenteElegida, seccionElegida, valor) {
            const linea = (seccion, fuente, valorLinea) => ({
                income: ingreso.code,
                income_name: ingreso.name,
                section: seccion,
                section_name: this.arrSecciones.find((item) => item.code === seccion)?.name ?? "",
                source: fuente?.code ?? "",
                source_name: fuente?.name ?? "",
                rubro: fuente?.rubro ?? "",
                rubro_name: fuente?.rubro_name ?? "",
                value: valorLinea,
            });
            return ingreso.type === "C" && ingreso.sources.length
                ? ingreso.sources.map((fuente) => linea(fuente.section || seccionElegida, fuente, Number(((parseFloat(fuente.percentage) / 100) * valor).toFixed(2))))
                : [linea(seccionElegida, fuenteElegida, valor)];
        },

        agregarIngreso() {
            const valor = parseNumber(this.strValor);
            const falta = [
                [this.objIngreso === null, "el ingreso"],
                [this.strSeccion === "", "la sección presupuestal"],
                [this.fuentesIngreso.length > 0 && this.strFuente === "", "la fuente"],
                [valor <= 0, "el valor"],
            ].filter(([isFalta]) => isFalta).map(([, nombre]) => nombre);
            if (falta.length) {
                this.alerta("Falta " + falta.join(", ") + ".", "warning");
                return;
            }
            const nuevas = this.lineasDe(this.objIngreso, this.fuentesIngreso.find((fuente) => fuente.code === this.strFuente), this.strSeccion, valor);
            const clave = (item) => [item.income, item.section, item.source].join("|");
            const agregadas = this.arrIngresos.map(clave);
            if (nuevas.some((nueva) => agregadas.includes(clave(nueva)))) {
                this.alerta("Ese ingreso ya está en la lista con la misma sección y fuente.", "warning");
                return;
            }
            this.arrIngresos.push(...nuevas);
            // La sección se queda para el siguiente ingreso.
            this.limpiarIngreso();
        },

        // ---------- Buscadores ----------

        abrirModal(tipo) {
            this.strModal = tipo;
            this.limpiarFiltrosIngreso();
            this.$nextTick(() => this.$refs.buscarModal?.focus());
        },

        elegirIngreso(ingreso) {
            if (!ingreso.usable) {
                this.alerta("La parametrización del ingreso está incompleta: le falta la cuenta presupuestal o la fuente.", "warning");
                return;
            }
            this.strModal = "";
            this.objIngreso = ingreso;
            this.strFuente = this.fuentesIngreso.length === 1 ? this.fuentesIngreso[0].code : "";
            this.$nextTick(() => this.$refs.valor?.focus());
        },

        limpiarFiltrosIngreso() {
            this.strBuscarModal = "";
            this.objFiltroIngreso = { tipo: "", causacion: "" };
        },

        // ---------- Guardar, reflejar y PDF ----------

        save() {
            if (this.isAgregando) {
                this.alerta("Tiene un ingreso sin agregar: agréguelo a la lista antes de guardar.", "warning");
                return;
            }
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datos(), this.strAvisoCausacion);
                return;
            }
            this.actualizar();
        },

        async actualizar() {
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
            await this.confirmarYEnviar("¿Está seguro de guardar los cambios?", "Sí, guardar", "actualizar", { liquidacion: this.objDocumento.number, ...this.datos() }, this.strAvisoCausacion);
        },

        async reflejar(numero) {
            await this.confirmarYEnviar(`¿Está seguro de reflejar la liquidación ${numero}?`, "Sí, reflejar", "reflejar", { liquidacion: numero });
        },

        async confirmarYEnviar(pregunta, boton, metodo, datos, aviso = "") {
            const result = await Swal.fire({ icon: "question", title: pregunta, text: aviso, showCancelButton: true, confirmButtonText: boton, cancelButtonText: "Cancelar" });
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
                await this.getDatos(datos.liquidacion);
            }
        },

        pdf() {
            if (this.objDocumento) {
                window.open(urlBase + "pdf/" + this.objDocumento.number, "_blank");
            }
        },
    },
});
