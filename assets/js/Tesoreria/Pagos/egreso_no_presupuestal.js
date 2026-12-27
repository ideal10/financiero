/**
 * Tesorería > Pagos > Egreso no presupuestal: Crear, Buscar y Ver. Los datos
 * vienen de app/Http/Controllers/Tesoreria/Pagos/EgresoNoPresupuestalController.php
 * (ver docs/es/tesoreria/egreso-no-presupuestal.md).
 *
 * El comprobante, los rubros y el neto en letras los calcula el servidor en `previsualizar`,
 * con las mismas reglas con que guarda.
 */
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { CREAR, documentoComun, montar, VER, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/pagos/egreso-no-presupuestal/";
const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const hoy = new Date();

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "egreso",
        articulo: "el egreso",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "También se anula su comprobante contable y deja de afectar el presupuesto.",
        plural: "egresos",
        filtros: { cuenta: "", pagado: "" },
    })],
    data() {
        return {
            urlTerceros: urlBase + "terceros",
            isEditable: false,
            arrConceptos: [],
            arrCatalogoRetenciones: [],
            arrCentros: [],
            arrCuentas: [],
            arrMedios: [],
            hayCaja: false,

            objTercero: null,
            strFecha: ymd(hoy),
            strConcepto: "",
            /** cheque, transferencia, caja o medio (sin situación de fondos). */
            strForma: "transferencia",
            objCuenta: null,
            strDocumento: "",
            strMedio: "",
            strResolucion: "",
            strFechaResolucion: "",
            objArchivo: null,
            /** El archivo que ya tenía, en Ver; vacío si se quitó. */
            strArchivoGuardado: "",
            strUrlArchivo: "",
            /** {kind, code, name, cost_center, cost_center_name, value} */
            arrLineas: [],
            /** {id, code, name, value, is_own} */
            arrRetenciones: [],
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",
            /** La cuenta con que se guardó, si ya no se puede usar. */
            strBancoAnterior: "",

            // La línea que se escribe
            /** La posición de la que se cambia; null al agregar una. */
            intLinea: null,
            objConcepto: null,
            strCentro: "",
            strValor: "",
            strRetencion: "",
            strValorRetencion: "",

            // Lo que respondió `previsualizar`
            arrComprobante: [],
            /** {rubro, rubro_name, source, source_name, value} */
            arrPresupuesto: [],
            strErrorRevision: "",
            isPeriodoAbierto: true,
            /** La fecha a la que corresponde isPeriodoAbierto. */
            strFechaRevisada: "",
            isRevisando: false,
            intRevision: 0,
            intEsperaRevision: null,

            isModalCuentas: false,
            strBuscarCuenta: "",
            isModalConceptos: false,
            strBuscarConcepto: "",
            strTipoConcepto: "",
        };
    },
    computed: {
        formasDePago() {
            return {
                transferencia: "Transferencia",
                cheque: "Cheque",
                ...(this.hayCaja || this.strForma === "caja" ? { caja: "Efectivo" } : {}),
                ...(this.arrMedios.length || this.strForma === "medio" ? { medio: "Sin situación de fondos" } : {}),
            };
        },
        isPorBanco() {
            return ["cheque", "transferencia"].includes(this.strForma);
        },
        lineasEnviadas() {
            return this.arrLineas.map((linea) => ({ tipo: linea.kind, codigo: linea.code, cc: linea.cost_center, valor: linea.value }));
        },
        retencionesEnviadas() {
            return this.arrRetenciones.map((retencion) => ({ id: retencion.id, valor: retencion.value }));
        },
        huellaActual() {
            return huella([this.datos(), this.objArchivo?.name ?? "", this.strArchivoGuardado]);
        },
        /** Si hay algo escrito en una línea que no se ha agregado. */
        isLineaPendiente() {
            return this.intLinea !== null || this.objConcepto !== null || this.strValor !== "";
        },
        isRetencionPendiente() {
            return this.strRetencion !== "" || this.strValorRetencion !== "";
        },
        hayCambios() {
            if (this.objDocumento !== null && !this.isEditable) {
                return false;
            }
            return this.isLineaPendiente || this.isRetencionPendiente || this.huellaActual !== this.strOriginal;
        },
        /** En Ver, sin cambios se muestra el comprobante guardado. */
        isVistaPrevia() {
            return this.objDocumento === null || this.hayCambios;
        },
        /** Uno que no ha afectado el presupuesto se puede guardar aunque no se le cambie nada. */
        puedeGuardar() {
            return this.hayCambios || (this.isEditable && this.objDocumento?.budget_pending === true);
        },
        isPresupuestoPrevio() {
            return this.isVistaPrevia || (this.isEditable && this.objDocumento.budget_pending);
        },
        rubrosAfectados() {
            return this.isPresupuestoPrevio ? this.arrPresupuesto : this.objDocumento.budget;
        },
        hayRetenciones() {
            return this.isPresupuestoPrevio ? this.arrRetenciones.length > 0 : this.objDocumento.withholdings.length > 0;
        },
        textoSinPresupuesto() {
            if (this.isPresupuestoPrevio && this.arrRetenciones.some((retencion) => retencion.is_own)) {
                return this.isRevisando ? "Calculando…" : "No se pueden calcular los rubros: el motivo está en el resumen.";
            }
            return this.isPresupuestoPrevio || !this.objDocumento.budget_pending ? "Las retenciones son de terceros: no afectan el presupuesto." : "No afectó el presupuesto.";
        },
        total() {
            return suma(this.arrLineas, "value");
        },
        retenido() {
            return suma(this.arrRetenciones, "value");
        },
        neto() {
            return round2(this.total - this.retenido);
        },
        /** Un cheque solo sale de una cuenta corriente. */
        cuentasFiltradas() {
            const texto = sinTildes(this.strBuscarCuenta.trim());
            return this.arrCuentas.filter((cuenta) => (this.strForma !== "cheque" || cuenta.type === "Corriente") && sinTildes([cuenta.number, cuenta.holder, cuenta.holder_name, cuenta.account, cuenta.account_name].join(" ")).includes(texto));
        },
        conceptosFiltrados() {
            const texto = sinTildes(this.strBuscarConcepto.trim());
            return this.arrConceptos.filter((concepto) => (this.strTipoConcepto === "" || concepto.kind === this.strTipoConcepto) && sinTildes(concepto.code + " " + concepto.name).includes(texto));
        },
        /** Las que no se han agregado. */
        retencionesLibres() {
            return this.arrCatalogoRetenciones.filter((retencion) => !this.arrRetenciones.some((agregada) => agregada.id === retencion.id));
        },
        textoSinComprobante() {
            if (!this.arrLineas.length) {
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
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Concepto", listo: this.strConcepto.trim() !== "" },
            ];
            if (this.isPorBanco) {
                lista.push(
                    { nombre: "Cuenta bancaria", listo: this.objCuenta !== null },
                    { nombre: this.strForma === "cheque" ? "Número del cheque" : "Número de la transferencia", listo: this.strDocumento.trim() !== "" },
                );
            } else {
                lista.push({ nombre: this.strForma === "medio" ? "Medio de pago" : "Forma de pago", listo: this.strForma === "caja" || (this.strForma === "medio" && this.strMedio !== "") });
            }
            lista.push({ nombre: "Al menos una retención o un ingreso por pagar", listo: this.arrLineas.length > 0 });
            if (this.arrLineas.length > 0 && this.neto < 0) {
                lista.push({ nombre: "Retenciones que no superen lo que se paga", listo: false });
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
            return huella(this.datos());
        },
    },
    watch: {
        paraRevisar() {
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
        enMiles,
        suma,

        // Los catálogos los carga mounted(), que sirve también a Ver.
        iniciarCrear() {},

        nombreTipo(tipo) {
            return { R: "Retención", I: "Ingreso" }[tipo] ?? "—";
        },

        textoAfecta(retencion) {
            return retencion.is_own ? "Propia: lo afecta" : "No lo afecta";
        },

        async cargarCatalogos() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrConceptos = objData.conceptos;
            this.arrCatalogoRetenciones = objData.retenciones;
            this.arrCentros = objData.centros;
            this.arrCuentas = objData.cuentas;
            this.arrMedios = objData.medios;
            this.hayCaja = objData.hay_caja;
            if (this.arrCentros.length === 1) {
                this.strCentro = this.arrCentros[0].code;
            }
            this.reconocerCuenta();
        },

        /** Lo llama getDatos() (documento_comun.js). */
        alCargarDocumento(objData) {
            this.strUrlArchivo = objData.archivo_url ?? "";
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
            this.strMedio = documento.payment_type === "medio" ? documento.medium_id : "";
            this.strResolucion = documento.resolution;
            this.strFechaResolucion = documento.resolution_date;
            this.quitarArchivo();
            this.strArchivoGuardado = documento.file;
            this.arrLineas = documento.lines.map(({ kind, code, name, cost_center, cost_center_name, value }) => ({ kind, code, name, cost_center, cost_center_name, value }));
            this.arrRetenciones = documento.withholdings.map((retencion) => ({ ...retencion }));
            this.strBancoAnterior = [documento.account_number, documento.payer, documento.account].filter((parte) => parte).join(" · ");
            this.objCuenta = null;
            this.limpiarLinea();
            this.strOriginal = this.huellaActual;
            this.reconocerCuenta();
        },

        /** Pone la cuenta guardada: el egreso y las cuentas llegan en cualquier orden. No es un cambio del usuario. */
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
            if (forma === "medio" && this.arrMedios.length === 1) {
                this.strMedio = this.arrMedios[0].id;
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

        // ---------- El archivo de la resolución ----------

        elegirArchivo(evento) {
            const archivo = evento.target.files[0] ?? null;
            const extensiones = evento.target.accept.split(",");
            if (archivo && !extensiones.includes("." + archivo.name.split(".").pop().toLowerCase())) {
                this.alerta("El archivo debe ser " + extensiones.join(", ").replaceAll(".", "").toUpperCase() + ".", "warning");
                this.quitarArchivo();
                return;
            }
            this.objArchivo = archivo;
        },

        quitarArchivo() {
            this.objArchivo = null;
            if (this.$refs.archivo) {
                this.$refs.archivo.value = "";
            }
        },

        // ---------- Lo que se paga ----------

        abrirConceptos() {
            this.strBuscarConcepto = "";
            this.isModalConceptos = true;
            this.$nextTick(() => this.$refs.buscarConcepto?.focus());
        },

        elegirConcepto(concepto) {
            this.objConcepto = concepto;
            this.isModalConceptos = false;
            this.$nextTick(() => this.$refs.valor?.focus());
        },

        agregarLinea() {
            const valor = parseNumber(this.strValor);
            const faltantes = [
                [this.objConcepto === null, "la retención o el ingreso"],
                [this.strCentro === "", "el centro de costo"],
                [!(valor > 0), "un valor mayor que cero"],
            ].filter(([isFalta]) => isFalta).map(([, nombre]) => nombre);
            if (faltantes.length) {
                this.alerta("Falta: " + faltantes.join(", ") + ".", "warning");
                return;
            }
            const linea = {
                kind: this.objConcepto.kind,
                code: this.objConcepto.code,
                name: this.objConcepto.name,
                cost_center: this.strCentro,
                cost_center_name: this.arrCentros.find((centro) => centro.code === this.strCentro)?.name ?? "",
                value: valor,
            };
            this.arrLineas.splice(this.intLinea ?? this.arrLineas.length, this.intLinea === null ? 0 : 1, linea);
            this.limpiarLinea();
        },

        /** Deja listo el renglón para otra; conserva el centro de costo, que suele repetirse. */
        limpiarLinea() {
            this.intLinea = null;
            this.objConcepto = null;
            this.strValor = "";
        },

        editarLinea(index) {
            const linea = this.arrLineas[index];
            this.intLinea = index;
            this.objConcepto = this.arrConceptos.find((concepto) => concepto.kind === linea.kind && concepto.code === linea.code) ?? null;
            this.strCentro = this.arrCentros.some((centro) => centro.code === linea.cost_center) ? linea.cost_center : "";
            this.strValor = formatNumber(linea.value);
            this.$nextTick(() => this.$refs.valor?.focus());
        },

        quitarLinea(index) {
            this.arrLineas.splice(index, 1);
            if (this.intLinea === index) {
                this.limpiarLinea();
            } else if (this.intLinea !== null && this.intLinea > index) {
                this.intLinea--;
            }
        },

        agregarRetencion() {
            const valor = parseNumber(this.strValorRetencion);
            const retencion = this.arrCatalogoRetenciones.find((item) => item.id === this.strRetencion);
            if (!retencion || !(valor > 0)) {
                this.alerta(retencion ? "Escriba un valor mayor que cero para la retención." : "Elija la retención que se practica.", "warning");
                return;
            }
            this.arrRetenciones.push({ id: retencion.id, code: retencion.code, name: retencion.name, value: valor, is_own: retencion.is_own });
            this.strRetencion = "";
            this.strValorRetencion = "";
        },

        // ---------- Lo que calcula el servidor ----------

        /** Todo menos el archivo. */
        datos() {
            return {
                fecha: this.strFecha,
                concepto: this.strConcepto.trim(),
                tercero: this.objTercero?.document ?? "",
                modo: this.strForma === "medio" ? "SSF" : "CSF",
                forma: this.strForma,
                cuenta: this.isPorBanco ? this.objCuenta?.account ?? "" : "",
                documento: this.isPorBanco ? this.strDocumento.trim() : "",
                medio: this.strForma === "medio" ? this.strMedio : "",
                resolucion: this.strResolucion.trim(),
                fecha_resolucion: this.strFechaResolucion,
                lineas: JSON.stringify(this.lineasEnviadas),
                retenciones: JSON.stringify(this.retencionesEnviadas),
            };
        },

        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            const objData = this.strFecha === "" ? { status: false, msg: "Escriba la fecha." } : await this.post("previsualizar", { ...this.datos(), ...(this.objDocumento ? { egreso: this.objDocumento.number } : {}) });
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.arrPresupuesto = objData.status ? objData.presupuesto : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            if (objData.status) {
                this.strLetras = objData.letras;
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
            }
        },

        // ---------- Guardar ----------

        datosConArchivo() {
            return {
                ...this.datos(),
                ...(this.objArchivo ? { archivo: this.objArchivo } : {}),
                ...(this.objDocumento?.file && !this.strArchivoGuardado ? { quitar_archivo: "1" } : {}),
            };
        },

        save() {
            if (this.isLineaPendiente || this.isRetencionPendiente) {
                this.alerta(this.isLineaPendiente ? "Tiene una retención o un ingreso sin agregar a la lista: agréguelo o cancélelo antes de guardar." : "Tiene una retención sin agregar: agréguela o deje vacíos sus campos antes de guardar.", "warning");
                return;
            }
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datosConArchivo());
                return;
            }
            this.actualizar();
        },

        async actualizar() {
            if (this.isLoading) {
                return;
            }
            const faltantes = this.requisitos.filter((requisito) => !requisito.listo);
            if (!this.puedeGuardar || faltantes.length > 0) {
                this.alerta(this.puedeGuardar ? "Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") + "." : "No hay cambios para guardar.", "warning");
                return;
            }
            const result = await Swal.fire({ icon: "question", title: "¿Está seguro de guardar los cambios?", text: "Se vuelven a escribir su afectación presupuestal y su comprobante contable.", showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const numero = this.objDocumento.number;
            const objData = await this.post("actualizar", { egreso: numero, ...this.datosConArchivo() });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            await this.getDatos(numero);
        },
    },
});
