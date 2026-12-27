/**
 * Tesorería > Traslados > Traslados bancos: Crear, Buscar y Ver. Los datos
 * vienen de app/Http/Controllers/Tesoreria/Traslados/TrasladosBancosController.php
 * (ver docs/es/tesoreria/traslados-bancos.md).
 *
 * El comprobante y el total en letras los calcula el servidor en
 * `previsualizar`, con las mismas reglas con que guarda.
 *
 * Casi todos los documentos llevan un solo traslado: lo que se escribe en el
 * paso 3 ya cuenta, sin agregarlo a una lista. La lista aparece con el segundo.
 */
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { CREAR, documentoComun, montar, VER, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/traslados/bancos/";
const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const contiene = (partes, texto) => sinTildes(partes.join(" ")).includes(sinTildes(texto.trim()));
const hoy = new Date();

const FONDOS = [
    { codigo: "CSF", nombre: "Con situación de fondos", detalle: "El traslado corriente (CSF)" },
    { codigo: "SSF", nombre: "Sin situación de fondos", detalle: "Queda por devolver (SSF)" },
    { codigo: "DEV", nombre: "Devolver un SSF", detalle: "Regresa el dinero de uno anterior" },
];

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "traslado",
        articulo: "el traslado",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "También se anula su comprobante contable.",
        plural: "traslados",
        filtros: { cuenta: "", clase: "" },
    })],
    data() {
        return {
            isEditable: false,
            opcionesFondos: FONDOS,
            arrCentros: [],
            arrCuentas: [],
            arrEntidades: [],
            /** Los de la entidad de destino, si es otra. */
            arrCentrosEntidad: [],
            arrCuentasEntidad: [],

            strFecha: ymd(hoy),
            strConcepto: "",
            isExterno: false,
            strEntidad: "",
            /**
             * Los traslados agregados: {transaction, origin, origin_cc, destination,
             * destination_cc, funds, returns, value}. origin y destination son cuentas
             * {account, number, holder_name}; account vacía si ya no está activa.
             */
            arrLineas: [],
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            // El traslado que se escribe
            /** Cuál de arrLineas se cambia; null si es uno nuevo. */
            intLinea: null,
            strFondos: "CSF",
            intDevuelve: 0,
            objOrigen: null,
            strCentroOrigen: "",
            objDestino: null,
            strCentroDestino: "",
            strTransaccion: "",
            strValor: "",

            // Lo que respondió `previsualizar`
            arrComprobante: [],
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            isRevisando: false,
            intRevision: 0,
            intEsperaRevision: null,

            isModalCuentas: false,
            strBuscarCuenta: "",
            /** Para qué lado se busca la cuenta: "origen" o "destino". */
            strLado: "origen",

            isModalPendientes: false,
            isCargandoPendientes: false,
            arrPendientes: [],
            strBuscarPendiente: "",

            isModalReversion: false,
            strFechaReversion: "",
            strMotivo: "",
        };
    },
    computed: {
        centrosDestino() {
            return this.isExterno ? this.arrCentrosEntidad : this.arrCentros;
        },
        cuentasDelLado() {
            return this.strLado === "destino" && this.isExterno ? this.arrCuentasEntidad : this.arrCuentas;
        },
        /** La escogida en el lado que se busca, para marcarla en la ventana. */
        objCuenta() {
            return this.strLado === "origen" ? this.objOrigen : this.objDestino;
        },
        /** El saldo que se le pide a la cuenta de la que sale; a la que recibe, ninguno. */
        saldoMinimo() {
            return this.strLado === "origen" ? parseNumber(this.strValor) : -Infinity;
        },
        cuentasFiltradas() {
            return this.cuentasDelLado.filter((cuenta) => contiene([cuenta.number, cuenta.holder, cuenta.holder_name, cuenta.account, cuenta.account_name], this.strBuscarCuenta));
        },
        pendientesFiltrados() {
            return this.arrPendientes.filter((pendiente) => contiene([pendiente.number, pendiente.concept, pendiente.transaction, pendiente.origin_number, pendiente.destination_number], this.strBuscarPendiente));
        },

        // ---------- El traslado que se escribe ----------

        /** Los centros de costo no cuentan: se quedan puestos para el siguiente. */
        isEscrito() {
            return this.intLinea !== null || this.strFondos === "DEV" || this.objOrigen !== null || this.objDestino !== null || this.strTransaccion.trim() !== "" || this.strValor !== "";
        },
        requisitosLinea() {
            return [
                ...(this.strFondos === "DEV" ? [{ nombre: "SSF que se devuelve", listo: this.intDevuelve > 0 }] : []),
                { nombre: "Cuenta y centro de costo de origen", listo: Boolean(this.objOrigen?.account) && this.strCentroOrigen !== "" },
                { nombre: "Cuenta y centro de costo de destino", listo: Boolean(this.objDestino?.account) && this.strCentroDestino !== "" },
                { nombre: "N.º de transacción", listo: this.strTransaccion.trim() !== "" },
                { nombre: "Valor", listo: parseNumber(this.strValor) > 0 },
            ];
        },
        isLineaCompleta() {
            return this.requisitosLinea.every((requisito) => requisito.listo);
        },
        /** Dónde queda en la lista; -1 si todavía no está completo y es nuevo. */
        posicionEscrita() {
            return this.intLinea ?? (this.isEscrito ? this.arrLineas.length : -1);
        },
        /** Lo que se guarda: los agregados y el que se escribe, si está completo. */
        lineasDocumento() {
            if (!this.isEscrito || !this.isLineaCompleta) {
                return this.arrLineas;
            }
            const lineas = [...this.arrLineas];
            lineas[this.posicionEscrita] = {
                transaction: this.strTransaccion.trim(),
                origin: this.objOrigen,
                origin_cc: this.strCentroOrigen,
                destination: this.objDestino,
                destination_cc: this.strCentroDestino,
                funds: this.strFondos,
                returns: this.strFondos === "DEV" ? this.intDevuelve : 0,
                value: parseNumber(this.strValor),
            };
            return lineas;
        },
        /** Con uno solo no hace falta la lista. */
        isVarios() {
            return this.arrLineas.length > (this.intLinea === null ? 0 : 1);
        },

        lineasEnviadas() {
            return this.lineasDocumento.map((linea) => ({
                transaccion: linea.transaction,
                cc_origen: linea.origin_cc,
                cuenta_origen: linea.origin.account,
                cc_destino: linea.destination_cc,
                cuenta_destino: linea.destination.account,
                fondos: linea.funds,
                devuelve: linea.returns,
                valor: linea.value,
            }));
        },
        /** Lo escrito a medias también es un cambio. */
        huellaActual() {
            const aMedias = this.isEscrito && !this.isLineaCompleta
                ? [this.intLinea, this.strFondos, this.intDevuelve, this.objOrigen?.number, this.strCentroOrigen, this.objDestino?.number, this.strCentroDestino, this.strTransaccion.trim(), this.strValor]
                : [];
            return huella([this.strFecha, this.strConcepto.trim(), this.strEntidad, this.lineasEnviadas, aMedias]);
        },
        hayCambios() {
            if (this.objDocumento !== null) {
                return this.isEditable && this.huellaActual !== this.strOriginal;
            }
            return this.isEscrito || this.isExterno || this.strConcepto.trim() !== "" || this.arrLineas.length > 0;
        },
        /** En Ver, sin cambios se muestra el comprobante guardado. */
        isVistaPrevia() {
            return this.objDocumento === null || this.hayCambios;
        },
        total() {
            return suma(this.lineasDocumento, "value");
        },
        textoSinComprobante() {
            if (!this.lineasDocumento.length) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            return this.isRevisando ? "Calculando…" : "No se puede armar el comprobante: el motivo está en el resumen.";
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
            ];
            if (this.isExterno) {
                lista.push({ nombre: "Entidad de destino", listo: this.strEntidad !== "" });
            }
            if (this.isEscrito || !this.arrLineas.length) {
                lista.push(...this.requisitosLinea);
            }
            if (this.strFecha !== "" && !this.isPeriodoAbierto) {
                lista.push({ nombre: "Fecha en un periodo que usted tenga abierto", listo: false });
            }
            if (this.strErrorRevision !== "") {
                lista.push({ nombre: "Corregir lo que dice el aviso", listo: false });
            }
            return lista;
        },
        /** Todo lo que cambia el comprobante. */
        paraRevisar() {
            return huella([this.strFecha, this.strConcepto.trim(), this.strEntidad, this.lineasEnviadas]);
        },

        // ---------- Ver ----------

        textoSoloConsulta() {
            const documento = this.objDocumento;
            if (documento.status !== "S") {
                return "Solo consulta: está " + documento.status_label.toLowerCase() + ".";
            }
            if (documento.returned_by) {
                return `Solo consulta: el traslado ${documento.returned_by} devolvió este. Para cambiarlo, anule primero ese.`;
            }
            if (this.$refs.periodoAbierto.value !== "1") {
                return "Solo consulta: su fecha está en un periodo cerrado.";
            }
            return documento.is_internal ? "Solo consulta." : "Solo consulta: solo se editan los traslados entre cuentas propias.";
        },
        avisoOtraEntidad() {
            const numero = this.objDocumento?.counterpart;
            return numero ? `Solo cambia en esta entidad: en la otra quedó con el número ${numero}, y allá hay que hacerlo aparte.` : "";
        },
    },
    watch: {
        paraRevisar() {
            if (Number(this.$refs.pageType.value) === VER && !this.isEditable) {
                return;
            }
            clearTimeout(this.intEsperaRevision);
            this.isRevisando = true;
            this.intEsperaRevision = setTimeout(() => this.revisar(), 350);
        },
        /** Al anular o reversar cambian los botones y el formulario: se carga la página otra vez. */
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
        const pagina = Number(this.$refs.pageType.value);
        this.isEditable = this.$refs.editable?.value === "1";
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
    methods: {
        enMiles,
        suma,

        // Los catálogos los carga mounted(), que sirve también a Ver.
        iniciarCrear() {},

        /** Uno reversado ya no cuenta, como uno anulado. */
        claseEstado(estado) {
            return estado === "S" ? "badge-success" : "badge-danger";
        },

        urlVer(numero) {
            return urlBase + "ver/" + numero;
        },

        nombreFondos(linea) {
            return linea.funds === "DEV" ? ("Devuelve SSF " + (linea.returns || "")).trim() : linea.funds;
        },

        async cargarCatalogos() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCentros = objData.centros;
            this.arrCuentas = objData.cuentas;
            this.arrEntidades = objData.entidades;
            if (this.arrCentros.length === 1 && this.objDocumento === null) {
                this.strCentroOrigen = this.strCentroDestino = this.arrCentros[0].code;
            }
        },

        llenarFormulario(documento) {
            this.strFecha = documento.date;
            this.strConcepto = documento.concept;
            this.arrLineas = documento.lines.map((linea) => ({
                transaction: linea.transaction,
                origin: linea.origin,
                origin_cc: linea.origin.cost_center,
                destination: linea.destination,
                destination_cc: linea.destination.cost_center,
                funds: linea.funds,
                returns: linea.returns ?? 0,
                value: linea.value,
            }));
            this.limpiarLinea();
            if (this.arrLineas.length === 1) {
                this.cargarLinea(0);
            }
            this.strOriginal = this.huellaActual;
        },

        // ---------- La clase de traslado ----------

        /** Lo de destino es de una entidad: si cambia, se vuelve a escoger. */
        async confirmarCambioDestino() {
            if (!this.arrLineas.length && this.objDestino === null) {
                return true;
            }
            const result = await Swal.fire({ icon: "question", title: "¿Cambiar a quién se traslada?", text: "Se quitan los traslados agregados y la cuenta de destino.", showCancelButton: true, confirmButtonText: "Sí, cambiar", cancelButtonText: "Cancelar" });
            return result.isConfirmed;
        },

        async cambiarTipo(isExterno) {
            if (isExterno === this.isExterno || !(await this.confirmarCambioDestino())) {
                return;
            }
            this.isExterno = isExterno;
            await this.ponerEntidad(isExterno && this.arrEntidades.length === 1 ? this.arrEntidades[0].code : "");
        },

        async cambiarEntidad(evento) {
            const codigo = evento.target.value;
            if (!(await this.confirmarCambioDestino())) {
                evento.target.value = this.strEntidad;
                return;
            }
            await this.ponerEntidad(codigo);
        },

        async ponerEntidad(codigo) {
            this.strEntidad = codigo;
            this.arrLineas = [];
            this.intLinea = null;
            this.strFondos = "CSF";
            this.intDevuelve = 0;
            this.objDestino = null;
            this.strCentroDestino = "";
            this.arrCentrosEntidad = [];
            this.arrCuentasEntidad = [];
            if (codigo === "") {
                this.copiarCentro();
                return;
            }
            const objData = await this.post("entidad", { destino: codigo });
            // Mientras respondía pudo escoger otra.
            if (codigo !== this.strEntidad) {
                return;
            }
            if (!objData.status) {
                this.strEntidad = "";
                this.alerta(objData.msg);
                return;
            }
            this.arrCentrosEntidad = objData.centros;
            this.arrCuentasEntidad = objData.cuentas;
            if (objData.centros.length === 1) {
                this.strCentroDestino = objData.centros[0].code;
            }
        },

        cambiarFondos(codigo) {
            if (codigo !== "DEV") {
                this.intDevuelve = 0;
            }
            this.strFondos = codigo;
            if (codigo === "DEV" && !this.intDevuelve) {
                this.abrirPendientes();
            }
        },

        async abrirPendientes() {
            this.strBuscarPendiente = "";
            this.isModalPendientes = true;
            this.isCargandoPendientes = true;
            this.$nextTick(() => this.$refs.buscarPendiente?.focus());
            const objData = await this.post("pendientes", { traslado: this.objDocumento?.number ?? "" });
            this.isCargandoPendientes = false;
            this.arrPendientes = objData.status ? objData.data : [];
            if (!objData.status) {
                this.alerta(objData.msg);
            }
        },

        /** El dinero regresa por donde vino: las cuentas y los centros, al revés. */
        elegirPendiente(pendiente) {
            const cuenta = (numero) => this.arrCuentas.find((opcion) => opcion.number === numero) ?? null;
            const centro = (codigo) => (this.arrCentros.some((opcion) => opcion.code === codigo) ? codigo : "");
            this.intDevuelve = pendiente.number;
            this.strTransaccion = pendiente.transaction;
            this.objOrigen = cuenta(pendiente.destination_number);
            this.strCentroOrigen = centro(pendiente.destination_cost_center);
            this.objDestino = cuenta(pendiente.origin_number);
            this.strCentroDestino = centro(pendiente.origin_cost_center);
            this.strValor = formatNumber(pendiente.value);
            if (this.strConcepto.trim() === "") {
                this.strConcepto = pendiente.concept;
            }
            this.isModalPendientes = false;
            if (this.objOrigen === null || this.objDestino === null) {
                this.alerta("Una de las cuentas de ese traslado ya no está activa: elija otra en el paso 3.", "warning");
            }
        },

        // ---------- Las cuentas ----------

        abrirCuentas(lado) {
            if (lado === "destino" && this.isExterno && this.strEntidad === "") {
                this.alerta("Primero elija la entidad de destino.", "warning");
                return;
            }
            this.strLado = lado;
            this.strBuscarCuenta = "";
            this.isModalCuentas = true;
            this.$nextTick(() => this.$refs.buscarCuenta?.focus());
        },

        elegirCuenta(cuenta) {
            if (this.strLado === "origen") {
                this.objOrigen = cuenta;
            } else {
                this.objDestino = cuenta;
            }
            this.isModalCuentas = false;
        },

        /** Casi siempre es el mismo en los dos lados. */
        copiarCentro() {
            if (!this.isExterno && this.strCentroDestino === "") {
                this.strCentroDestino = this.strCentroOrigen;
            }
        },

        textoBanco(cuenta) {
            return cuenta.holder_name + " · " + (cuenta.account || "ya no está activa: elija otra");
        },

        textoCuenta(cuenta) {
            return [cuenta.number, cuenta.holder_name, cuenta.account_name, cuenta.account && "cuenta contable " + cuenta.account].filter((parte) => parte).join(" · ");
        },

        // ---------- Varios traslados en un documento ----------

        /** Pasa el que se escribe a la lista. Devuelve si quedó: no, si está a medias. */
        guardarLinea() {
            if (!this.isEscrito) {
                return true;
            }
            if (!this.isLineaCompleta) {
                const faltantes = this.requisitosLinea.filter((requisito) => !requisito.listo).map((requisito) => requisito.nombre.toLowerCase());
                this.alerta("Antes termine el traslado del paso 3. Falta: " + faltantes.join(", ") + ".", "warning");
                return false;
            }
            this.arrLineas = this.lineasDocumento;
            this.limpiarLinea();
            return true;
        },

        agregarOtro() {
            if (!this.isEscrito) {
                this.alerta("Escriba primero este traslado.", "warning");
                return;
            }
            if (this.guardarLinea()) {
                this.$nextTick(() => this.$refs.transaccion?.focus());
            }
        },

        /** Conserva los centros de costo, que suelen repetirse. */
        limpiarLinea() {
            this.intLinea = null;
            this.strFondos = "CSF";
            this.intDevuelve = 0;
            this.objOrigen = null;
            this.objDestino = null;
            this.strTransaccion = "";
            this.strValor = "";
        },

        cargarLinea(index) {
            const linea = this.arrLineas[index];
            this.intLinea = index;
            this.strFondos = linea.funds;
            this.intDevuelve = linea.returns;
            this.objOrigen = linea.origin;
            this.strCentroOrigen = linea.origin_cc;
            this.objDestino = linea.destination;
            this.strCentroDestino = linea.destination_cc;
            this.strTransaccion = linea.transaction;
            this.strValor = formatNumber(linea.value);
        },

        editarLinea(index) {
            if (this.guardarLinea()) {
                this.cargarLinea(index);
                this.$nextTick(() => this.$refs.transaccion?.focus());
            }
        },

        quitarLinea(index) {
            const escrita = this.posicionEscrita;
            this.arrLineas = this.arrLineas.filter((linea, posicion) => posicion !== index);
            if (index === escrita) {
                this.limpiarLinea();
            } else if (this.intLinea !== null && this.intLinea > index) {
                this.intLinea--;
            }
            if (this.arrLineas.length === 1 && !this.isEscrito) {
                this.cargarLinea(0);
            }
        },

        // ---------- Lo que calcula el servidor ----------

        datos() {
            return { traslado: this.objDocumento?.number ?? "", fecha: this.strFecha, concepto: this.strConcepto.trim(), destino: this.strEntidad, lineas: JSON.stringify(this.lineasEnviadas) };
        },

        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            const objData = this.strFecha === "" ? { status: false, msg: "Escriba la fecha." } : await this.post("previsualizar", this.datos());
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            if (objData.status) {
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
            }
        },

        // ---------- Guardar ----------

        save() {
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datos(), this.isExterno ? "Se guarda también en la base de la entidad de destino." : "");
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
            const result = await Swal.fire({ icon: "question", title: "¿Está seguro de guardar los cambios?", text: "Se vuelve a escribir su comprobante contable.", showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar" });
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

        // ---------- Anular y reversar ----------

        isSinGuardar() {
            if (this.hayCambios) {
                this.alerta("Tiene cambios sin guardar: guárdelos, o recargue la página para descartarlos.", "warning");
            }
            return this.hayCambios;
        },

        anularTraslado() {
            if (this.objDocumento && !this.isSinGuardar()) {
                this.anular(this.objDocumento, ("También se anula su comprobante contable. " + this.avisoOtraEntidad).trim());
            }
        },

        abrirReversion() {
            if (!this.objDocumento || this.isSinGuardar()) {
                return;
            }
            this.strFechaReversion = ymd(hoy) < this.objDocumento.date ? this.objDocumento.date : ymd(hoy);
            this.strMotivo = "";
            this.isModalReversion = true;
            this.$nextTick(() => this.$refs.motivo?.focus());
        },

        async reversar() {
            if (this.isLoading) {
                return;
            }
            if (this.strFechaReversion === "" || this.strFechaReversion < this.objDocumento.date) {
                this.alerta("La fecha de la reversión no puede ser anterior a la del traslado.", "warning");
                return;
            }
            if (this.strMotivo.trim().length <= 12) {
                this.alerta("Explique por qué se reversa, con más de 12 caracteres.", "warning");
                return;
            }
            this.isLoading = true;
            const numero = this.objDocumento.number;
            const objData = await this.post("reversar", { traslado: numero, fecha: this.strFechaReversion, concepto: this.strMotivo.trim() });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.isModalReversion = false;
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            await this.getDatos(numero);
        },
    },
});
