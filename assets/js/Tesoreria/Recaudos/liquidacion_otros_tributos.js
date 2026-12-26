/**
 * Tesorería > Recaudo > Liquidación de otros tributos: Crear, Buscar y Ver.
 * Los datos vienen de LiquidacionOtrosTributosController (ver
 * docs/es/tesoreria/liquidacion-otros-tributos.md).
 *
 * El comprobante, los rubros, los avisos y el total en letras los calcula el
 * servidor en `previsualizar`, con las mismas reglas con que guarda.
 */
import { enMiles, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { claseLiquidacion, CREAR, documentoComun, montar, VER, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/ingresos/otros-recaudos/";
const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
/** Los ingresos sin pasar por fetch, para que cargando.js no tape la pantalla cada vez que se vuelve a la pestaña. */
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
        filtros: { recibo: "" },
        sinFechas: ["recibo"],
    })],
    data() {
        return {
            isEditable: false,
            arrCatalogo: [],

            objTercero: null,
            strFecha: ymd(hoy),
            strConcepto: "",

            /** Los ingresos usados cuya parametrización cambió con el formulario abierto. */
            arrParametrosCambiados: [],
            isRevisandoParametros: false,
            /** En Ver: hay que volver a guardar para que el comprobante quede con los parámetros nuevos. */
            isParametrosActualizados: false,

            // El ingreso que se está agregando
            objIngreso: null,
            strCantidad: "",
            strValor: "",

            arrIngresos: [],
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            // Lo que respondió `previsualizar`
            arrComprobante: [],
            arrPresupuesto: [],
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
            objFiltroIngreso: { tipo: "", precio: "" },
        };
    },
    computed: {
        /** La línea guardada va sin cantidad: así conserva su valor aunque el precio ya sea otro. */
        lineasEnviadas() {
            return this.arrIngresos.map((linea) => ({ ingreso: linea.income, cantidad: linea.quantity, valor: linea.value }));
        },
        huellaActual() {
            return huella([this.objTercero?.document ?? "", this.strFecha, this.strConcepto.trim(), this.lineasEnviadas]);
        },
        isAgregando() {
            return this.objIngreso !== null || this.strValor !== "";
        },
        /** En Crear, la fecha no cuenta: no es trabajo que se pierda. */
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
        /** El valor del ingreso que se está agregando: con precio fijo, el precio por la cantidad. */
        valorIngreso() {
            return this.objIngreso?.price > 0 ? round2(this.objIngreso.price * parseNumber(this.strCantidad)) : parseNumber(this.strValor);
        },
        textoSinComprobante() {
            if (!this.arrIngresos.length) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            if (this.isRevisando) {
                return "Calculando…";
            }
            return "No se puede armar el comprobante: el motivo está en el resumen.";
        },
        /** Los rubros de lo que hay en pantalla o, sin cambios, de lo guardado. */
        presupuesto() {
            return this.isVistaPrevia ? this.arrPresupuesto : this.objDocumento.budget;
        },
        textoSinPresupuesto() {
            if (this.isVistaPrevia && !this.arrIngresos.length) {
                return "Aquí verá los rubros que se van a afectar.";
            }
            return this.isVistaPrevia && this.isRevisando ? "Calculando…" : "Ninguno de los ingresos tiene rubro presupuestal.";
        },
        /** Lo que hace falta para guardar; LiquidacionForm y LiquidacionRecorder lo revisan otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Tercero", listo: this.objTercero !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" },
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
            return huella([this.strFecha, this.objTercero?.document ?? "", this.lineasEnviadas]);
        },
        codigosAgregados() {
            return this.arrIngresos.map((linea) => linea.income);
        },
        /** Los ingresos de la liquidación, con el que se está agregando, como están parametrizados. */
        ingresosUsados() {
            return this.arrCatalogo.filter((ingreso) => this.codigosAgregados.includes(ingreso.code) || ingreso.code === this.objIngreso?.code);
        },
        /** El presupuesto lo escribe el recibo de caja, no la liquidación: hasta entonces no está en la ejecución. */
        strAvisoEjecucion() {
            if (this.objDocumento !== null && ["N", "R"].includes(this.objDocumento.status)) {
                return "";
            }
            const lineas = this.objDocumento !== null && !this.isEditable ? this.objDocumento.lines : this.arrIngresos;
            if (lineas.length && !this.presupuesto.length) {
                return this.isRevisando ? "" : "Estos ingresos no afectan el presupuesto: no se verán en la ejecución de ingresos.";
            }
            if (this.objDocumento?.collection) {
                return `Ya se ve en la ejecución presupuestal de ingresos, con el recibo de caja ${this.objDocumento.collection}.`;
            }
            return "La liquidación no se ve en la ejecución presupuestal de ingresos: se reflejará en estos rubros solo cuando se haga su recibo de caja.";
        },
        ingresosFiltrados() {
            const texto = sinTildes(this.strBuscarModal.trim());
            const { tipo, precio } = this.objFiltroIngreso;
            return this.arrCatalogo.filter((ingreso) => (tipo === "" || (ingreso.type === "C") === (tipo === "C"))
                && (precio === "" || (ingreso.price > 0) === (precio === "1"))
                && sinTildes([ingreso.code, ingreso.name, ...ingreso.lines.flatMap((linea) => [linea.rubro, linea.rubro_name, linea.source, linea.source_name])].join(" ")).includes(texto));
        },
        hayFiltrosIngreso() {
            return this.strBuscarModal !== "" || this.objFiltroIngreso.tipo !== "" || this.objFiltroIngreso.precio !== "";
        },
        urlRecaudo() {
            return `${base_url}/tesoreria/recaudos/recibos-caja/ver/${this.objDocumento.collection}`;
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
        },

        llenarFormulario(documento) {
            this.objTercero = documento.third_party === "" ? null : { document: documento.third_party, name: documento.third_party_name };
            this.strFecha = documento.date;
            this.isParametrosActualizados = false;
            this.strConcepto = documento.concept;
            this.arrIngresos = documento.lines.map((linea) => ({ ...linea, value: Number(linea.value), price: 0, quantity: "" }));
            this.limpiarIngreso();
            this.strOriginal = this.huellaActual;
        },

        // ---------- Lo que calcula el servidor ----------

        datos() {
            return {
                fecha: this.strFecha,
                tercero: this.objTercero?.document ?? "",
                concepto: this.strConcepto,
                lineas: JSON.stringify(this.lineasEnviadas),
            };
        },

        /** Trae el comprobante, los rubros y los avisos de lo que hay en pantalla. */
        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            const objData = this.strFecha === ""
                ? { status: false, msg: "Escriba la fecha." }
                : await this.post("previsualizar", { ...this.datos(), liquidacion: this.objDocumento?.number ?? "" });
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.arrPresupuesto = objData.status ? objData.presupuesto : [];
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
        },

        detalleCambio(viejo, nuevo) {
            if (nuevo === null) {
                return "ya no está activo";
            }
            const precio = (ingreso) => (ingreso.price > 0 ? `$${this.$formatNumber(ingreso.price)}` : "valor libre");
            return [
                [viejo.name !== nuevo.name, `el nombre ahora es ${nuevo.name}`],
                [viejo.price !== nuevo.price, `el precio pasó de ${precio(viejo)} a ${precio(nuevo)}`],
                [viejo.usable !== nuevo.usable, nuevo.usable ? "quedó completa" : "quedó incompleta"],
                [huella(viejo.lines) !== huella(nuevo.lines), "cambió el rubro, la fuente o el reparto"],
            ].filter(([isCambio]) => isCambio).map(([, texto]) => texto).join("; ") || "cambiaron sus cuentas u otros parámetros";
        },

        /**
         * Pasa los ingresos cambiados a su parametrización nueva. Lo agregado
         * con precio toma el precio nuevo por la misma cantidad; lo guardado y
         * lo de valor libre conservan su valor. Los que ya no se pueden
         * liquidar igual salen de la lista y se dice cuáles.
         */
        actualizarParametros() {
            const cambiados = new Map(this.arrParametrosCambiados.map(({ code, nuevo }) => [code, nuevo]));
            const guardadas = new Map((this.objDocumento?.lines ?? []).map((linea) => [linea.income, Number(linea.value)]));
            const retirados = [];
            const lineas = this.arrIngresos.flatMap((linea) => {
                if (!cambiados.has(linea.income)) {
                    return [linea];
                }
                const nuevo = cambiados.get(linea.income);
                const isSinCantidad = linea.quantity === "" && guardadas.get(linea.income) !== linea.value;
                if (!nuevo?.usable || (nuevo.price > 0 && isSinCantidad)) {
                    retirados.push(`${linea.income} por $${this.$formatNumber(linea.value)}`);
                    return [];
                }
                if (linea.quantity === "") {
                    return [{ ...linea, income_name: nuevo.name }];
                }
                return [nuevo.price > 0
                    ? { ...linea, income_name: nuevo.name, price: nuevo.price, value: round2(nuevo.price * linea.quantity) }
                    : { ...linea, income_name: nuevo.name, price: 0, quantity: "" }];
            });
            if (this.objIngreso !== null && cambiados.has(this.objIngreso.code)) {
                const nuevo = cambiados.get(this.objIngreso.code);
                if (nuevo?.usable) {
                    this.objIngreso = nuevo;
                    this.strCantidad ||= "1";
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

        rubrosDe(ingreso) {
            return ingreso?.lines.filter((linea) => linea.rubro !== "") ?? [];
        },

        // ---------- Ingresos ----------

        limpiarIngreso() {
            this.objIngreso = null;
            this.strCantidad = "";
            this.strValor = "";
        },

        agregarIngreso() {
            const isConPrecio = this.objIngreso?.price > 0;
            const cantidad = parseNumber(this.strCantidad);
            const falta = [
                [this.objIngreso === null, "el ingreso"],
                [isConPrecio && cantidad < 1, "la cantidad (1 o más)"],
                [!isConPrecio && this.valorIngreso <= 0, "el valor"],
            ].filter(([isFalta]) => isFalta).map(([, nombre]) => nombre);
            if (falta.length) {
                this.alerta("Falta " + falta.join(", ") + ".", "warning");
                return;
            }
            if (this.codigosAgregados.includes(this.objIngreso.code)) {
                this.alerta("Ese ingreso ya está en la lista: quítelo para cambiar su valor.", "warning");
                return;
            }
            this.arrIngresos.push({
                income: this.objIngreso.code,
                income_name: this.objIngreso.name,
                price: this.objIngreso.price,
                quantity: isConPrecio ? cantidad : "",
                value: this.valorIngreso,
            });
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
                this.alerta("El ingreso no se puede escoger. " + ingreso.missing, "warning");
                return;
            }
            this.strModal = "";
            this.objIngreso = ingreso;
            this.strCantidad = ingreso.price > 0 ? "1" : "";
            this.strValor = "";
            this.$nextTick(() => (ingreso.price > 0 ? this.$refs.cantidad : this.$refs.valor)?.focus());
        },

        limpiarFiltrosIngreso() {
            this.strBuscarModal = "";
            this.objFiltroIngreso = { tipo: "", precio: "" };
        },

        // ---------- Guardar y PDF ----------

        save() {
            if (this.isAgregando) {
                this.alerta("Tiene un ingreso sin agregar: agréguelo a la lista antes de guardar.", "warning");
                return;
            }
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datos());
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
            await this.confirmarYEnviar("¿Está seguro de guardar los cambios?", "Sí, guardar", "actualizar", { liquidacion: this.objDocumento.number, ...this.datos() });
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
            await this.getDatos(datos.liquidacion);
        },

        pdf() {
            if (this.objDocumento) {
                window.open(urlBase + "pdf/" + this.objDocumento.number, "_blank");
            }
        },

        /** Pide el número de la factura electrónica. Solo cambia ese dato: lo demás que se esté editando no se pierde. */
        async registrarFactura() {
            if (this.isLoading || !this.objDocumento) {
                return;
            }
            const result = await Swal.fire({
                title: "Factura electrónica",
                text: "Número de la factura de la liquidación " + this.objDocumento.number + ". Déjelo vacío para quitarlo.",
                input: "text",
                inputValue: this.objDocumento.invoice,
                inputAttributes: { maxlength: "30", "aria-label": "Número de la factura electrónica" },
                showCancelButton: true,
                confirmButtonText: "Guardar",
                cancelButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            const factura = String(result.value ?? "").trim();
            this.isLoading = true;
            const objData = await this.post("registrar-factura", { liquidacion: this.objDocumento.number, factura });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.objDocumento.invoice = factura;
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
        },

        factura() {
            if (this.objDocumento) {
                window.open(urlBase + "factura-pdf/" + this.objDocumento.number, "_blank");
            }
        },
    },
});
