/**
 * Tesorería > Pagos > Legalización de comisión: Crear, Buscar y Ver. Los datos
 * vienen de app/Http/Controllers/Tesoreria/Pagos/LegalizacionComisionController.php
 * (ver docs/es/tesoreria/legalizacion-comision.md).
 *
 * El comprobante, las cuentas y lo que se puede legalizar los da el servidor en
 * `previsualizar`, con las mismas reglas con que guarda.
 */
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";
import { CREAR, documentoComun, montar, VER, ymd } from "../documento_comun.js";

const urlBase = base_url + "/tesoreria/pagos/legalizacion-comision/";
const suma = (lista, campo) => round2(lista.reduce((total, item) => total + Number(item[campo]), 0));
const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const hoy = new Date();
let claveAnexo = 0;

montar({
    mixins: [documentoComun({
        urlBase,
        parametro: "legalizacion",
        articulo: "la legalización",
        plural: "legalizaciones",
        desde: ymd(new Date(hoy.getFullYear(), 0, 1)),
        alAnular: "También se anula su comprobante contable, y la obligación queda otra vez por legalizar.",
        filtros: { obligacion: "", concepto: "" },
        sinFechas: ["obligacion"],
    })],
    data() {
        return {
            urlTerceros: urlBase + "terceros",
            isEditable: false,
            arrConceptos: [],

            /** {number, date, purpose, third_party, third_party_name, net, refunded, balance} */
            objObligacion: null,
            strObligacion: "",
            strFecha: ymd(hoy),
            strDetalle: "",
            /** {third_party, third_party_name, concept, concept_name, value} */
            arrGastos: [],
            /** {clave, id, nombre, url, archivo}: id y url los guardados; archivo, los nuevos. */
            arrAnexos: [],
            /** Lo guardado, para saber si hay cambios en Ver. */
            strOriginal: "",

            // El gasto que se escribe
            /** La posición del que se cambia; null al agregar uno. */
            intGasto: null,
            objTercero: null,
            objConcepto: null,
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

            isModalObligaciones: false,
            strBuscarObligacion: "",
            arrObligaciones: [],
            isBuscandoObligaciones: false,
            intBusqueda: 0,
            intEsperaBusqueda: null,
            isModalConceptos: false,
            strBuscarConcepto: "",
        };
    },
    computed: {
        total() {
            return suma(this.arrGastos, "value");
        },
        saldo() {
            return this.objObligacion ? round2(this.objObligacion.balance - this.total) : 0;
        },
        isExcedida() {
            return this.objObligacion !== null && this.saldo < 0;
        },
        huellaActual() {
            return huella([this.datos(), this.arrAnexos.map((anexo) => [anexo.id, anexo.clave, anexo.nombre])]);
        },
        /** Si hay algo escrito en un gasto que no se ha agregado. El tercero solo no cuenta: viene puesto. */
        isGastoPendiente() {
            return this.intGasto !== null || this.objConcepto !== null || this.strValor !== "";
        },
        hayCambios() {
            if (this.objDocumento !== null && !this.isEditable) {
                return false;
            }
            return this.isGastoPendiente || this.huellaActual !== this.strOriginal;
        },
        /** En Ver, sin cambios se muestra el comprobante guardado. */
        isVistaPrevia() {
            return this.objDocumento === null || this.hayCambios;
        },
        conceptosFiltrados() {
            const texto = sinTildes(this.strBuscarConcepto.trim());
            return this.arrConceptos.filter((concepto) => sinTildes(concepto.code + " " + concepto.name).includes(texto));
        },
        textoSinComprobante() {
            if (this.objObligacion === null || !this.arrGastos.length) {
                return "Aquí verá las cuentas que se van a afectar.";
            }
            return this.isRevisando ? "Calculando…" : "No se puede armar el comprobante: el motivo está en el resumen.";
        },
        /** Lo que hace falta para guardar; el servidor lo revisa otra vez. */
        requisitos() {
            const lista = [
                { nombre: "Obligación de la comisión", listo: this.objObligacion !== null },
                { nombre: "Fecha", listo: this.strFecha !== "" && this.strFecha >= (this.objObligacion?.date ?? "") },
                { nombre: "Detalle", listo: this.strDetalle.trim() !== "" },
                { nombre: "Al menos un gasto, sin pasar de lo que queda por legalizar", listo: this.arrGastos.length > 0 && !this.isExcedida },
            ];
            if (this.arrAnexos.some((anexo) => anexo.nombre.trim() === "")) {
                lista.push({ nombre: "Nombre de cada anexo", listo: false });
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
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrConceptos = objData.conceptos;
        }
    },
    methods: {
        enMiles,
        suma,

        // Los conceptos los carga mounted(), que sirve también a Ver.
        iniciarCrear() {},

        /** Lo llama getDatos() (documento_comun.js). */
        alCargarDocumento({ documento }) {
            if (!this.isEditable) {
                return;
            }
            this.objObligacion = {
                number: documento.obligation,
                date: documento.obligation_date,
                purpose: documento.purpose,
                third_party: documento.third_party,
                third_party_name: documento.third_party_name,
                net: documento.net,
                refunded: documento.refunded,
                balance: round2(documento.net - documento.refunded),
            };
            this.strFecha = documento.date;
            this.strDetalle = documento.detail;
            this.arrGastos = documento.expenses.map(({ third_party, third_party_name, concept, concept_name, value }) => ({ third_party, third_party_name, concept, concept_name, value }));
            this.arrAnexos = documento.attachments.map(({ id, name, url }) => ({ clave: "g" + id, id, nombre: name, url, archivo: null }));
            this.limpiarGasto();
            this.strOriginal = this.huellaActual;
        },

        // ---------- La obligación ----------

        abrirObligaciones() {
            this.strBuscarObligacion = "";
            this.arrObligaciones = [];
            this.isModalObligaciones = true;
            this.buscarObligaciones();
            this.$nextTick(() => this.$refs.buscarObligacion?.focus());
        },

        buscarAlEscribir() {
            clearTimeout(this.intEsperaBusqueda);
            this.intEsperaBusqueda = setTimeout(() => this.buscarObligaciones(), 300);
        },

        async buscarObligaciones() {
            const busqueda = ++this.intBusqueda;
            this.isBuscandoObligaciones = true;
            const objData = await this.post("obligaciones", { buscar: this.strBuscarObligacion });
            // Una respuesta que llega tarde no reemplaza la de la última búsqueda.
            if (busqueda !== this.intBusqueda) {
                return;
            }
            this.isBuscandoObligaciones = false;
            this.arrObligaciones = objData.status ? objData.data : [];
            if (!objData.status) {
                this.alerta(objData.msg);
            }
        },

        /** El número digitado. */
        async buscarObligacion() {
            const obligacion = this.strObligacion.trim();
            this.objObligacion = null;
            if (obligacion === "") {
                return;
            }
            const objData = await this.post("obligacion", { obligacion });
            if (!objData.status) {
                this.strObligacion = "";
                this.alerta(objData.msg, "warning");
                return;
            }
            this.elegirObligacion(objData.obligacion);
        },

        /** El primer gasto se propone a nombre del beneficiario: casi siempre son sus viáticos. */
        elegirObligacion(obligacion) {
            if (this.objTercero === null || this.objTercero.document === this.objObligacion?.third_party) {
                this.objTercero = { document: obligacion.third_party, name: obligacion.third_party_name };
            }
            this.objObligacion = obligacion;
            this.strObligacion = obligacion.number;
            this.isModalObligaciones = false;
        },

        // ---------- Los gastos ----------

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

        agregarGasto() {
            const valor = parseNumber(this.strValor);
            const faltantes = [
                [this.objTercero === null, "a quién se le pagó"],
                [this.objConcepto === null, "el concepto"],
                [!(valor > 0), "un valor mayor que cero"],
            ].filter(([isFalta]) => isFalta).map(([, nombre]) => nombre);
            if (faltantes.length) {
                this.alerta("Falta: " + faltantes.join(", ") + ".", "warning");
                return;
            }
            const gasto = {
                third_party: this.objTercero.document,
                third_party_name: this.objTercero.name,
                concept: this.objConcepto.code,
                concept_name: this.objConcepto.name,
                value: valor,
            };
            this.arrGastos.splice(this.intGasto ?? this.arrGastos.length, this.intGasto === null ? 0 : 1, gasto);
            this.limpiarGasto();
        },

        /** Deja listo el renglón para otro; conserva el tercero, que suele repetirse. */
        limpiarGasto() {
            this.intGasto = null;
            this.objConcepto = null;
            this.strValor = "";
        },

        editarGasto(index) {
            const gasto = this.arrGastos[index];
            this.intGasto = index;
            // Sin nombre, el tercero guardado no existe: hay que elegirlo otra vez.
            this.objTercero = gasto.third_party_name ? { document: gasto.third_party, name: gasto.third_party_name } : null;
            this.objConcepto = this.arrConceptos.find((concepto) => concepto.code === gasto.concept) ?? null;
            this.strValor = formatNumber(gasto.value);
            this.$nextTick(() => this.$refs.valor?.focus());
        },

        quitarGasto(index) {
            this.arrGastos.splice(index, 1);
            if (this.intGasto === index) {
                this.limpiarGasto();
            } else if (this.intGasto !== null && this.intGasto > index) {
                this.intGasto--;
            }
        },

        // ---------- Los anexos ----------

        elegirArchivos(evento) {
            const archivos = [...evento.target.files];
            const rechazados = archivos.filter((archivo) => !archivo.name.toLowerCase().endsWith(".pdf"));
            if (rechazados.length) {
                this.alerta("Solo se admiten PDF: no se agregó " + rechazados.map((archivo) => archivo.name).join(", ") + ".", "warning");
            }
            archivos.filter((archivo) => !rechazados.includes(archivo)).forEach((archivo) => {
                this.arrAnexos.push({ clave: "n" + ++claveAnexo, id: null, nombre: archivo.name.replace(/\.pdf$/i, "").slice(0, 200), url: null, archivo });
            });
            evento.target.value = "";
        },

        // ---------- Lo que calcula el servidor ----------

        /** Todo menos los anexos. */
        datos() {
            return {
                fecha: this.strFecha,
                obligacion: this.objObligacion?.number ?? "",
                detalle: this.strDetalle.trim(),
                gastos: JSON.stringify(this.arrGastos.map((gasto) => ({ tercero: gasto.third_party, concepto: gasto.concept, valor: gasto.value }))),
            };
        },

        async revisar() {
            const revision = ++this.intRevision;
            const fecha = this.strFecha;
            this.isRevisando = true;
            const objData = fecha === "" ? { status: false, msg: "Escriba la fecha." } : await this.post("previsualizar", { ...this.datos(), ...(this.objDocumento ? { legalizacion: this.objDocumento.number } : {}) });
            // Una respuesta que llega tarde no reemplaza la de la última revisión.
            if (revision !== this.intRevision) {
                return;
            }
            this.isRevisando = false;
            this.arrComprobante = objData.status ? objData.comprobante : [];
            this.strErrorRevision = objData.status ? objData.error : objData.msg;
            if (objData.status) {
                this.isPeriodoAbierto = objData.periodo_abierto;
                this.strFechaRevisada = fecha;
                // Pudieron registrar una devolución mientras se llenaba.
                if (objData.obligacion !== null && this.objObligacion?.number === objData.obligacion.number) {
                    this.objObligacion = objData.obligacion;
                }
            }
        },

        // ---------- Guardar ----------

        datosConAnexos() {
            const nuevos = this.arrAnexos.filter((anexo) => anexo.archivo !== null);
            const conservados = this.arrAnexos.map((anexo) => anexo.id);
            return {
                ...this.datos(),
                ...Object.fromEntries(nuevos.flatMap((anexo, index) => [[`archivos[${index}]`, anexo.archivo], [`nombres[${index}]`, anexo.nombre.trim()]])),
                ...(this.objDocumento ? { quitar: JSON.stringify(this.objDocumento.attachments.map((anexo) => anexo.id).filter((id) => !conservados.includes(id))) } : {}),
            };
        },

        save() {
            if (this.isGastoPendiente) {
                this.alerta("Tiene un gasto sin agregar a la lista: agréguelo o déjelo vacío antes de guardar.", "warning");
                return;
            }
            if (this.objDocumento === null) {
                this.guardarDocumento(this.datosConAnexos(), this.saldo > 0 ? `Quedan $${formatNumber(this.saldo)} sin legalizar: el beneficiario debe devolverlos.` : "");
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
            const numero = this.objDocumento.number;
            const objData = await this.post("actualizar", { legalizacion: numero, ...this.datosConAnexos() });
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
