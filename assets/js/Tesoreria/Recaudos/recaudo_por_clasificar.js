/**
 * Tesorería > Recaudo por clasificar: Crear, Buscar y Ver. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Recaudos/RecaudoPorClasificarController.php
 * (ver docs/es/tesoreria/recaudo-por-clasificar.md).
 *
 * El comprobante, los avisos y el total en letras los calcula el servidor en
 * `previsualizar`, con las mismas reglas con que guarda. El ingreso no se
 * escoge: es el que la entidad fijó para los recaudos por clasificar.
 */
import { enMiles, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { CREAR, documentoComun, montar, VER, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/recaudos/por-clasificar/";
const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
/** Los catálogos sin pasar por fetch, para que cargando.js no tape la pantalla cada vez que se vuelve a la pestaña. */
const leerCatalogos = (recaudo) => new Promise((resolve) => {
    const formData = new FormData();
    formData.append("recaudo", recaudo);
    const peticion = new XMLHttpRequest();
    peticion.open("POST", urlBase + "datos-iniciales");
    peticion.responseType = "json";
    peticion.onload = () => resolve(peticion.response ?? { status: false, msg: "No se pudieron cargar los datos." });
    peticion.onerror = () => resolve({ status: false, msg: "No se pudo comunicar con el servidor." });
    peticion.send(formData);
});
const clases = { S: "badge-warning", I: "badge-success" };
const hoy = new Date();

// Los enlaces viejos a Buscar señalan el recaudo con ?recibo=N.
const parametros = new URLSearchParams(window.location.search);
if (parametros.has("recibo") && !parametros.has("documento")) {
    parametros.set("documento", parametros.get("recibo"));
    parametros.delete("recibo");
    window.history.replaceState(null, "", window.location.pathname + "?" + parametros.toString());
}

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "recaudo",
        articulo: "el recaudo",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "También se anula su comprobante contable.",
        plural: "recaudos",
        filtros: { identificacion: "", cuenta: "" },
        sinFechas: ["identificacion"],
    })],
    data() {
        return {
            isEditable: false,
            /** Los ingresos que puede llevar; el primero es el de las líneas nuevas. */
            arrCatalogo: [],
            isCatalogoCargado: false,
            arrCentros: [],
            arrCuentas: [],
            strVigencia: "",

            objTercero: null,
            objCuenta: null,
            strFecha: ymd(hoy),
            strConcepto: "",
            strCentro: "",
            strValor: "",
            arrIngresos: [],
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            /** Los ingresos usados cuya parametrización cambió con el formulario abierto. */
            arrParametrosCambiados: [],
            objCatalogosNuevos: null,
            isRevisandoParametros: false,
            /** En Ver: hay que volver a guardar para que el comprobante quede con los parámetros nuevos. */
            isParametrosActualizados: false,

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

            // La identificación manual, en Ver
            isManual: false,
            strComprobante: "",

            urlTerceros: urlBase + "terceros",
            urlIdentificado: base_url + "/tesoreria/recaudos/identificar/ver/",
            urlIdentificar: base_url + "/tesoreria/recaudos/identificar/crear",
        };
    },
    computed: {
        objIngreso() {
            return this.arrCatalogo[0] ?? null;
        },
        lineasEnviadas() {
            return this.arrIngresos.map((linea) => ({ ingreso: linea.code, valor: linea.value }));
        },
        huellaActual() {
            return huella([this.objTercero?.document ?? "", this.objCuenta?.account ?? "", this.strFecha, this.strConcepto.trim(), this.strCentro, this.lineasEnviadas]);
        },
        /** En Crear, la fecha y el centro de costo que vienen puestos no cuentan: no son trabajo que se pierda. */
        hayCambios() {
            if (this.objDocumento !== null) {
                return this.isEditable && (this.strValor !== "" || this.isParametrosActualizados || this.huellaActual !== this.strOriginal);
            }
            return this.objTercero !== null || this.objCuenta !== null || this.strConcepto.trim() !== "" || this.strValor !== "" || this.arrIngresos.length > 0;
        },
        /** En Ver, sin cambios se muestra el comprobante guardado. */
        isVistaPrevia() {
            return this.objDocumento === null || this.hayCambios;
        },
        total() {
            return suma(this.arrIngresos, "value");
        },
        cuentasFiltradas() {
            const texto = sinTildes(this.strBuscarCuenta.trim());
            return this.arrCuentas.filter((cuenta) => sinTildes([cuenta.number, cuenta.holder, cuenta.holder_name, cuenta.account, cuenta.account_name].join(" ")).includes(texto));
        },
        textoSinComprobante() {
            if (!this.arrIngresos.length) {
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
                { nombre: "Cuenta bancaria", listo: this.objCuenta !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Centro de costo", listo: this.strCentro !== "" },
                { nombre: "Al menos un ingreso", listo: this.arrIngresos.length > 0 },
            ];
            if (this.strFecha !== "" && !this.isPeriodoAbierto) {
                lista.push({ nombre: "Fecha en un periodo que usted tenga abierto", listo: false });
            }
            if (this.strErrorRevision !== "") {
                lista.push({ nombre: "Corregir lo que dice el aviso", listo: false });
            }
            if (this.arrParametrosCambiados.length) {
                lista.push({ nombre: "Actualizar los parámetros que cambiaron", listo: false });
            }
            return lista;
        },
        /** El contribuyente y el concepto no son obligatorios: puede que el extracto no los diga. */
        strAvisoVacios() {
            const vacios = [[this.objTercero === null, "contribuyente"], [this.strConcepto.trim() === "", "concepto"]].filter(([isVacio]) => isVacio).map(([, nombre]) => nombre);
            return vacios.length ? `Va sin ${vacios.join(" ni ")}: puede guardarlo así si todavía no lo sabe.` : "";
        },
        /** Ni este recaudo ni su identificación escriben en el presupuesto. */
        strAvisoEjecucion() {
            const estado = this.objDocumento?.status ?? "S";
            if (estado === "S") {
                return "Este recaudo no se ve en la ejecución presupuestal de ingresos. Cuando se sepa de qué es, identifíquelo y registre el recaudo del ingreso que corresponda: ese es el que se verá en la ejecución.";
            }
            return estado === "I" ? "Este recaudo no se ve en la ejecución presupuestal de ingresos, tampoco al identificarlo: allí se ve el recaudo con que se registró después el ingreso que era." : "";
        },
        textoIdentificacion() {
            const documento = this.objDocumento;
            if (documento.status !== "I") {
                return "—";
            }
            if (documento.manual_mode === "open") {
                return "Comprobante manual " + documento.manual_voucher;
            }
            return documento.identification ? "Ingreso identificado " + documento.identification : "Manual, sin número";
        },
        /** Como la página vieja, también en uno anulado; no si ya tiene su ingreso identificado. */
        isManualDisponible() {
            const { manual_mode: modo, status, identification } = this.objDocumento;
            return modo !== "locked" && !(modo === "pending" && status === "I" && identification);
        },
        hayCambiosManual() {
            return this.objDocumento !== null && this.isManual && this.strComprobante !== this.objDocumento.manual_voucher;
        },
        /** Todo lo que cambia el comprobante o los avisos. */
        paraRevisar() {
            return huella([this.strFecha, this.objCuenta?.account ?? "", this.strCentro, this.lineasEnviadas]);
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
        /** Al cambiar de estado (se anuló o se identificó) cambian los botones y el formulario: se carga la página otra vez. */
        objDocumento(nuevo, anterior) {
            if (anterior !== null && nuevo.status !== anterior.status) {
                permitirSalida();
                setTimeout(() => window.location.reload(), 1500);
                return;
            }
            this.isManual = nuevo.manual_mode !== "pending";
            this.strComprobante = nuevo.manual_voucher;
            if (this.isEditable) {
                this.llenarFormulario(nuevo);
            }
        },
    },
    mounted() {
        const pagina = Number(this.$refs.pageType.value);
        this.isEditable = this.$refs.editable?.value === "1";
        if (pagina === VER) {
            protegerSalida(() => this.hayCambios || this.hayCambiosManual);
        }
        if (this.isEditable) {
            this.cargarCatalogos();
        }
        if (this.isEditable || pagina === CREAR) {
            window.addEventListener("focus", () => this.revisarParametros());
        }
    },
    methods: {
        claseEstado: (estado) => clases[estado] ?? "badge-danger",

        enMiles,
        suma,

        // ---------- Formulario ----------

        iniciarCrear() {
            this.cargarCatalogos();
        },

        leerCatalogos() {
            return leerCatalogos(this.isEditable ? this.$refs.intConsecutivo.value : "");
        },

        async cargarCatalogos() {
            const objData = await this.leerCatalogos();
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrCatalogo = objData.ingresos;
            this.isCatalogoCargado = true;
            this.arrCentros = objData.centros;
            this.arrCuentas = objData.cuentas;
            this.strVigencia = objData.vigencia;
            // Como la página vieja, un recaudo nuevo propone el primer centro de costo.
            if (!this.isEditable) {
                this.strCentro = this.arrCentros[0]?.code ?? "";
            }
        },

        llenarFormulario(documento) {
            this.objTercero = documento.third_party === "" ? null : { document: documento.third_party, name: documento.third_party_name };
            // Si la cuenta ya no está activa no hay contable que debitar: se escoge otra.
            this.objCuenta = documento.bank_account === "" ? null : { account: documento.bank_account, number: documento.bank_account_number, account_name: documento.bank_name };
            this.strFecha = documento.date;
            this.strConcepto = documento.concept;
            this.strCentro = documento.cost_center;
            this.strValor = "";
            this.arrIngresos = documento.lines.map((linea) => ({ code: linea.code, name: linea.name, value: Number(linea.value) }));
            this.isParametrosActualizados = false;
            this.strOriginal = this.huellaActual;
        },

        agregarIngreso() {
            const valor = parseNumber(this.strValor);
            if (this.objIngreso === null || !(valor > 0)) {
                this.alerta("Escriba un valor mayor que cero.", "warning");
                return;
            }
            this.arrIngresos.push({ code: this.objIngreso.code, name: this.objIngreso.name, value: valor });
            this.strValor = "";
            this.$nextTick(() => this.$refs.valor?.focus());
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

        /** La sección y el medio de pago del código: aquí no se escogen. */
        codigoRubro(rubro) {
            return rubro.replace("{seccion}", "Sección").replace("{medio}", "CSF/SSF");
        },

        // ---------- Lo que calcula el servidor ----------

        datos() {
            return {
                fecha: this.strFecha,
                cuenta: this.objCuenta?.account ?? "",
                concepto: this.strConcepto,
                tercero: this.objTercero?.document ?? "",
                cc: this.strCentro,
                lineas: JSON.stringify(this.lineasEnviadas),
            };
        },

        /** Trae el comprobante y los avisos de lo que hay en pantalla. */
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
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            if (objData.status) {
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
            }
        },

        // ---------- Parámetros del ingreso ----------

        urlParametros(codigo) {
            return base_url + "/tesoreria/ingresos/otros-tributos/editar/" + encodeURIComponent(codigo);
        },

        /** Al volver a la pestaña mira si cambió la parametrización de los ingresos del recaudo, o cuál es el ingreso. */
        async revisarParametros() {
            if (!this.isCatalogoCargado || this.isRevisandoParametros) {
                return;
            }
            this.isRevisandoParametros = true;
            const objData = await this.leerCatalogos();
            this.isRevisandoParametros = false;
            if (!objData.status) {
                return;
            }
            this.arrCentros = objData.centros;
            this.arrCuentas = objData.cuentas;
            const nuevos = new Map(objData.ingresos.map((ingreso) => [ingreso.code, ingreso]));
            const usados = this.arrCatalogo.filter((ingreso) => this.arrIngresos.some((linea) => linea.code === ingreso.code));
            this.arrParametrosCambiados = usados
                .filter((viejo) => nuevos.get(viejo.code)?.fingerprint !== viejo.fingerprint || nuevos.get(viejo.code).name !== viejo.name)
                .map((viejo) => ({ code: viejo.code, name: viejo.name, detalle: this.detalleCambio(viejo, nuevos.get(viejo.code) ?? null) }));
            if (this.arrParametrosCambiados.length) {
                this.objCatalogosNuevos = objData.ingresos;
            } else {
                this.arrCatalogo = objData.ingresos;
            }
        },

        detalleCambio(viejo, nuevo) {
            if (nuevo === null) {
                return "ya no es el ingreso de los recaudos por clasificar";
            }
            return [
                [viejo.name !== nuevo.name, `el nombre ahora es ${nuevo.name}`],
                [huella(viejo.rubros) !== huella(nuevo.rubros), "cambió su rubro presupuestal"],
            ].filter(([isCambio]) => isCambio).map(([, texto]) => texto).join("; ") || "cambiaron sus cuentas u otros parámetros";
        },

        /** Pasa las líneas a la parametrización nueva, con el mismo valor; si el ingreso es otro, al nuevo. */
        actualizarParametros() {
            this.arrCatalogo = this.objCatalogosNuevos;
            const nuevos = new Map(this.arrCatalogo.map((ingreso) => [ingreso.code, ingreso]));
            this.arrIngresos = this.arrIngresos.flatMap((linea) => {
                const ingreso = nuevos.get(linea.code) ?? this.objIngreso;
                return ingreso === null ? [] : [{ ...linea, code: ingreso.code, name: ingreso.name }];
            });
            this.arrParametrosCambiados = [];
            this.objCatalogosNuevos = null;
            this.isParametrosActualizados = true;
            // Las cuentas pueden cambiar aunque las líneas queden iguales.
            this.revisar();
            Swal.fire({ icon: "success", title: "Parámetros actualizados", showConfirmButton: false, timer: 1500 });
        },

        // ---------- Guardar ----------

        save() {
            if (this.strValor !== "") {
                this.alerta("Tiene un valor sin agregar: agréguelo a la lista antes de guardar.", "warning");
                return;
            }
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datos(), this.strAvisoVacios);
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
            await this.confirmarYEnviar("¿Está seguro de guardar los cambios?", "actualizar", { recaudo: this.objDocumento.number, ...this.datos() }, this.strAvisoVacios);
        },

        async guardarIdentificacion() {
            if (this.hayCambios) {
                this.alerta("Guarde primero los cambios del recaudo.", "warning");
                return;
            }
            // Un número vacío, o que no sea número, queda en 0 y ya no se puede cambiar.
            const aviso = Number.parseInt(this.strComprobante, 10) > 0 ? "El recaudo quedará identificado." : "Sin un número de comprobante, el recaudo quedará identificado y ya no podrá cambiarlo.";
            await this.confirmarYEnviar("¿Está seguro de guardar la identificación manual?", "identificacion-manual", { recaudo: this.objDocumento.number, comprobante: this.strComprobante }, aviso);
        },

        async confirmarYEnviar(pregunta, metodo, datos, aviso) {
            const result = await Swal.fire({ icon: "question", title: pregunta, text: aviso, showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar" });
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
            await this.getDatos(datos.recaudo);
        },
    },
});
