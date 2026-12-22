/**
 * Presupuesto > Registro de contratos > Crear and Editar: the contract
 * registration form, its scope items or warehouse articles, its files by
 * stage and, when editing, its PDF, minuta, start record and additions.
 * The data comes from RegistroContratoController (see
 * docs/es/presupuesto/registro-contrato.md). Replaces ccp-registroContratoCrear.php,
 * ccp-registroContratoEditar.php and
 * presupuesto_ccpet/registroContrato/js/registro_functions.js.
 */
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import { alerta, botones, enviarFormulario, estados, fechaDmy, formatNumber, post, urlBase } from "./registro_contrato_comun.js";

const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

/** The page size of the search windows. */
const POR_PAGINA = 25;

/**
 * The end date of the term, as Modules\Contratacion\RegistroContrato\PlazoContrato
 * works it out: the whole months added (a missing day rolls over), the
 * fraction as round(fraction × 30.44) days, ending the day before.
 */
function fechaTerminacion(inicio, meses, dias) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(inicio || "")) {
        return "";
    }
    const [anio, mes, dia] = inicio.split("-").map(Number);
    const totalMeses = Number(meses) || 0;
    const enteros = Math.floor(totalMeses);
    const extra = Math.round((totalMeses - enteros) * 30.44) + (parseInt(dias, 10) || 0) - 1;
    const fecha = new Date(Date.UTC(anio, mes - 1 + enteros, dia));
    fecha.setUTCDate(fecha.getUTCDate() + extra);
    return fecha.toISOString().slice(0, 10);
}

/** Comma thousands for a value being typed, up to two decimals. */
function miles(texto) {
    const limpio = String(texto ?? "").replace(/[^0-9.]/g, "");
    const [entero, ...resto] = limpio.split(".");
    const conMiles = entero.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    return resto.length ? conMiles + "." + resto.join("").slice(0, 2) : conMiles;
}

const formVacio = (hoy) => ({
    date: hoy,
    startDate: hoy,
    cdp: 0,
    cdpFiscalYear: "",
    isAddition: false,
    principalId: 0,
    principalNumber: "",
    isReserve: false,
    governmentType: 1,
    secopType: 4,
    documentType: 0,
    contractType: 0,
    contractNumber: "",
    actNumber: "",
    actDate: "",
    purpose: "",
    thirdParty: "",
    thirdPartyName: "",
    bankAccount: "",
    supervisor: "",
    supervisorName: "",
    supervisorPost: "",
    assignee: "",
    assigneeName: "",
    value: "",
    months: "0",
    days: "0",
    guarantees: "",
    paymentTerms: "",
    secopUrl: "",
    secopCode: "",
    goesToWarehouse: "N",
    procurementPlan: "",
    procurementMethod: "",
    items: [],
    articles: [],
});

const itemVacio = () => ({ description: "", unit: "", quantity: "", unitValue: "" });
const articuloVacio = () => ({ article_code: "", description: "", unit: "", quantity: "", unitValue: "" });

/** The files picked and not yet saved, by document key (kept out of Vue's reactivity). */
const archivosNuevos = new Map();

const app = {
    data() {
        return {
            isLoading: false,
            isCargado: false,
            strError: "",
            intId: 0,
            intNumero: 0,
            strVigencia: "",
            strEstado: "",
            strHoy: ymd(new Date()),
            objVecinos: { previous: null, next: null },
            blnPuedeGuardar: true,
            strTab: "general",
            estados,
            arrTiposGobernacion: [],
            arrTiposSecop: [],
            arrTiposContrato: [],
            arrAreas: [],
            arrDocumentos: [],
            objForm: formVacio(ymd(new Date())),
            strGuardado: "",
            strValor: "",
            strUrlGuardada: "",
            objItem: itemVacio(),
            objArticulo: articuloVacio(),
            arrAdiciones: [],
            objArchivos: {},
            arrHistorial: {},
            objHistorial: null,
            objPendientes: {},
            objNombresNuevos: {},
            intArchivos: 0,
            intNuevosArchivos: 0,
            strModal: "",
            strDestinoTercero: "",
            strBuscarModal: "",
            strUnspsc: "",
            arrModal: [],
            intPaginaModal: 1,
            intPaginasModal: 1,
            intTotalModal: 0,
            objFiltroCdp: { area: 0, dateFrom: "", dateTo: "", number: "" },
            pausa: null,
        };
    },
    computed: {
        blnBloqueado() {
            return this.intId > 0 && !this.blnPuedeGuardar;
        },
        strFechaTerminacion() {
            return fechaTerminacion(this.objForm.startDate, this.objForm.months, this.objForm.days);
        },
        /** Whether the form differs from what was saved, or has files waiting. */
        hayCambios() {
            return !this.blnBloqueado && (huella(this.objForm) !== this.strGuardado || this.intNuevosArchivos > 0);
        },
        /** La lista que se guarda: los artículos si ingresa al almacén, si no los items. */
        listaItems() {
            return this.objForm.goesToWarehouse === "S" ? this.objForm.articles : this.objForm.items;
        },
        /** Lo que hace falta para guardar (RegistroContratoForm::check()); el servidor lo vuelve a revisar. */
        requisitos() {
            const f = this.objForm;
            const conTexto = (valor) => String(valor ?? "").trim() !== "";
            const lista = [
                { nombre: "CDP", listo: Number(f.cdp) > 0 },
                { nombre: "Fecha de registro", listo: conTexto(f.date) },
            ];
            if (f.isAddition) {
                lista.push({ nombre: "Registro principal de la adición", listo: Number(f.principalId) > 0 });
            }
            if (Number(f.documentType) !== 2 && !f.isReserve) {
                lista.push({ nombre: "Número de contrato", listo: conTexto(f.contractNumber) }, { nombre: "Código SECOP", listo: conTexto(f.secopCode) });
            }
            lista.push({ nombre: "Objeto", listo: conTexto(f.purpose) }, { nombre: "Tercero", listo: conTexto(f.thirdParty) });
            return lista;
        },
        /** Los campos con (*) que están vacíos y que el servidor no exige. */
        strSinLlenar() {
            const f = this.objForm;
            const vacios = [
                [f.documentType == 2 && !String(f.actNumber ?? "").trim(), "número del acto"],
                [f.documentType == 2 && !f.actDate, "fecha del acto"],
                [!f.bankAccount, "cuenta bancaria"],
                [!(Number(f.value) > 0), "valor"],
                [!(Number(f.months) > 0 || Number(f.days) > 0), "duración"],
                [!String(f.paymentTerms ?? "").trim(), "forma de pago"],
            ];
            return vacios.filter(([vacio]) => vacio).map(([, nombre]) => nombre).join(", ");
        },
        tituloModal() {
            return {
                cdp: "Buscar certificados de disponibilidad presupuestal (CDP)",
                principal: "Buscar registros de contratos (vigencia " + this.objForm.date.slice(0, 4) + ")",
                articulo: "Listado de artículos de almacén",
                banco: "Cuentas bancarias del tercero",
                tercero: "Terceros",
            }[this.strModal] ?? "";
        },
        mensajeModalVacio() {
            return {
                cdp: "No hay CDP sin registro de contrato con esos filtros.",
                principal: "No hay registros de contratos en la vigencia.",
                articulo: "No hay artículos con esa búsqueda.",
                banco: "El tercero no tiene cuentas bancarias registradas.",
                tercero: "No se encontraron terceros.",
            }[this.strModal] ?? "";
        },
    },
    async mounted() {
        this.intId = Number(this.$refs.intId.value) || 0;
        protegerSalida(() => this.hayCambios);
        await this.getDatosIniciales();
        if (this.intId) {
            await this.getDatos();
        } else {
            this.marcarGuardado();
            this.isCargado = true;
        }
    },
    methods: {
        botones,
        fechaDmy,

        /** " (n)" con los documentos de la etapa que ya tienen archivo guardado; nada si no hay. */
        contarAnexos(etapa) {
            const cuantos = this.arrDocumentos.filter((d) => d.stage === etapa && this.objArchivos[d.key]?.length).length;
            return cuantos ? " (" + cuantos + ")" : "";
        },

        marcarGuardado() {
            this.strGuardado = huella(this.objForm);
        },

        async getDatosIniciales() {
            const objData = await post("datos-iniciales");
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.strHoy = objData.hoy;
            this.arrTiposGobernacion = objData.tipos_gobernacion;
            this.arrTiposSecop = objData.tipos_secop;
            this.arrTiposContrato = objData.tipos_contrato;
            this.arrAreas = objData.areas;
            this.arrDocumentos = objData.documentos;
            if (!this.intId) {
                this.objForm = formVacio(objData.hoy);
            }
        },

        async getDatos() {
            this.isLoading = true;
            const objData = await post("datos", { id: this.intId });
            this.isLoading = false;
            if (!objData.status) {
                this.strError = objData.msg;
                this.isCargado = false;
                return;
            }
            const r = objData.registro;
            this.intNumero = r.number;
            this.strVigencia = r.fiscalYear;
            this.strEstado = r.status;
            this.objVecinos = objData.vecinos;
            this.blnPuedeGuardar = Boolean(objData.puede_guardar);
            this.arrAdiciones = r.additions;
            this.objArchivos = objData.documentos;
            this.arrHistorial = objData.historial ?? {};
            this.strUrlGuardada = r.secopUrl;
            const valor = (texto) => (texto === null || texto === undefined ? "" : String(texto));
            this.objForm = {
                date: r.date,
                startDate: r.startDate,
                cdp: r.cdp,
                cdpFiscalYear: r.fiscalYear,
                isAddition: r.isAddition,
                principalId: r.principalId,
                principalNumber: r.principalNumber,
                isReserve: r.isReserve,
                governmentType: r.governmentType,
                secopType: r.secopType,
                documentType: r.documentType,
                contractType: r.contractType,
                contractNumber: r.contractNumber,
                actNumber: r.actNumber,
                actDate: r.actDate,
                purpose: r.purpose,
                thirdParty: r.thirdParty,
                thirdPartyName: r.thirdPartyName,
                bankAccount: r.bankAccount,
                supervisor: r.supervisor,
                supervisorName: r.supervisorName,
                supervisorPost: r.supervisorPost,
                assignee: r.assignee,
                assigneeName: r.assigneeName,
                value: valor(r.value),
                months: valor(r.months),
                days: valor(r.days),
                guarantees: r.guarantees,
                paymentTerms: r.paymentTerms,
                secopUrl: r.secopUrl,
                secopCode: r.secopCode,
                goesToWarehouse: r.goesToWarehouse ? "S" : "N",
                procurementPlan: r.procurementPlan,
                procurementMethod: r.procurementMethod,
                items: r.items,
                articles: r.articles,
            };
            this.strValor = miles(this.objForm.value);
            this.limpiarArchivos();
            this.marcarGuardado();
            if (this.strTab === "adiciones" && (r.isAddition || !r.additions.length)) {
                this.strTab = "general";
            }
            this.isCargado = true;
        },

        formatearValor() {
            this.strValor = miles(this.strValor);
            this.objForm.value = this.strValor.replace(/,/g, "");
        },

        /** A saved line's total (lines the legacy screen saved keep their cents), else quantity × unit value. */
        subtotal(linea) {
            if (typeof linea.total === "number") {
                return linea.total;
            }
            return Math.round((Number(linea.quantity) || 0) * (Number(linea.unitValue ?? linea.unit_value) || 0) * 100) / 100;
        },

        total(lineas) {
            return lineas.reduce((suma, linea) => suma + this.subtotal(linea), 0);
        },

        agregarItem(esArticulo) {
            const linea = esArticulo ? this.objArticulo : this.objItem;
            const completo = linea.description.trim() !== "" && linea.unit.trim() !== "" && (!esArticulo || linea.article_code !== "");
            if (!completo || linea.quantity === "" || linea.unitValue === "" || isNaN(Number(linea.quantity)) || isNaN(Number(linea.unitValue))) {
                alerta("Todos los campos con (*) son obligatorios" + (esArticulo ? ", para agregar un artículo" : ""), "warning");
                return;
            }
            if (this.subtotal(linea) <= 0) {
                alerta("El valor subtotal debe ser mayor a 0 para poder agregar el item", "warning");
                return;
            }
            const nueva = {
                description: linea.description.trim(),
                unit: esArticulo ? linea.unit : linea.unit.trim().toUpperCase(),
                quantity: Number(linea.quantity),
                unit_value: Number(linea.unitValue),
                article_code: esArticulo ? linea.article_code : null,
            };
            if (esArticulo) {
                this.objForm.articles.push(nueva);
                this.objArticulo = articuloVacio();
            } else {
                this.objForm.items.push(nueva);
                this.objItem = itemVacio();
            }
        },

        /* Search windows */

        buscarConPausa(buscar) {
            clearTimeout(this.pausa);
            this.pausa = setTimeout(() => buscar(1), 300);
        },

        abrirModal(tipo) {
            this.strModal = tipo;
            this.strBuscarModal = "";
            this.arrModal = [];
            this.intPaginaModal = 1;
            this.intPaginasModal = 1;
            this.intTotalModal = 0;
        },

        paginaModal(pagina) {
            ({ cdp: this.buscarCdps, principal: this.buscarPrincipales, articulo: this.buscarArticulos })[this.strModal]?.(pagina);
        },

        mostrarPagina(objData, pagina) {
            this.isLoading = false;
            if (!objData.status) {
                this.arrModal = [];
                alerta(objData.msg);
                return;
            }
            this.arrModal = objData.data;
            this.intPaginaModal = pagina;
            this.intPaginasModal = objData.paginas;
            this.intTotalModal = objData.total;
        },

        abrirCdps() {
            if (this.blnBloqueado || this.intId) {
                return;
            }
            this.abrirModal("cdp");
            if (!this.objFiltroCdp.dateFrom) {
                this.objFiltroCdp.dateFrom = this.strHoy.slice(0, 4) + "-01-01";
                this.objFiltroCdp.dateTo = this.strHoy;
            }
            this.buscarCdps(1);
        },

        async buscarCdps(pagina = 1) {
            this.isLoading = true;
            const f = this.objFiltroCdp;
            this.mostrarPagina(await post("cdps", { date_from: f.dateFrom, date_to: f.dateTo, area: f.area, number: f.number, text: this.strBuscarModal, per_page: POR_PAGINA, page: pagina }), pagina);
        },

        async elegirCdp(cdp) {
            this.strModal = "";
            const form = this.objForm;
            form.cdp = cdp.number;
            form.cdpFiscalYear = cdp.fiscalYear;
            form.purpose = cdp.purpose;
            form.value = String(cdp.value);
            this.strValor = miles(form.value);
            const objData = await post("solicitud", { cdp: cdp.number, fiscal_year: cdp.fiscalYear });
            if (!objData.status) {
                alerta(objData.msg);
                return;
            }
            const s = objData.solicitud;
            form.documentType = s.documentType;
            form.contractType = s.contractType;
            form.actNumber = s.actNumber;
            form.actDate = s.actDate;
            form.procurementPlan = s.procurementPlan === "0" ? "NO APLICA" : s.procurementPlan;
            form.procurementMethod = s.procurementMethod;
            form.months = s.months;
        },

        cambiarAdicion() {
            if (!this.objForm.isAddition) {
                this.objForm.principalId = 0;
                this.objForm.principalNumber = "";
            }
        },

        abrirPrincipales() {
            if (this.blnBloqueado) {
                return;
            }
            if (!this.objForm.cdp) {
                alerta("Por favor, selecciona primero el CDP antes de elegir el contrato principal.", "warning");
                return;
            }
            this.abrirModal("principal");
            this.buscarPrincipales(1);
        },

        async buscarPrincipales(pagina = 1) {
            this.isLoading = true;
            this.mostrarPagina(await post("principales", { fiscal_year: this.objForm.date.slice(0, 4), text: this.strBuscarModal, per_page: POR_PAGINA, page: pagina }), pagina);
        },

        /** Takes the principal's contract data, as the legacy screen did. */
        elegirPrincipal(registro) {
            if (this.intId && registro.id === this.intId) {
                alerta("No puede seleccionar el mismo registro como consecutivo principal.", "warning");
                return;
            }
            this.strModal = "";
            Object.assign(this.objForm, {
                principalId: registro.id,
                principalNumber: String(registro.number),
                governmentType: registro.governmentType,
                documentType: registro.documentType,
                contractType: registro.contractType,
                contractNumber: registro.contractNumber,
                thirdParty: registro.thirdParty,
                thirdPartyName: registro.thirdPartyName,
                bankAccount: registro.bankAccount,
                supervisor: registro.supervisor,
                supervisorName: registro.supervisorName,
                supervisorPost: "",
                secopCode: registro.secopCode,
                paymentTerms: registro.paymentTerms,
                secopType: registro.secopType,
            });
            if (registro.supervisor) {
                this.getTercero("supervisor");
            }
        },

        abrirTerceros(destino) {
            if (this.blnBloqueado) {
                return;
            }
            this.strDestinoTercero = destino;
            this.abrirModal("tercero");
            this.buscarTerceros();
        },

        async buscarTerceros() {
            this.isLoading = true;
            const objData = await post("terceros", { keyword: this.strBuscarModal });
            this.isLoading = false;
            this.arrModal = objData.status ? objData.data : [];
        },

        elegirTercero(documento) {
            this.strModal = "";
            const campo = { tercero: "thirdParty", supervisor: "supervisor", cesion: "assignee" }[this.strDestinoTercero];
            this.objForm[campo] = documento;
            this.getTercero(this.strDestinoTercero);
        },

        /**
         * Loads the name of the third party typed or picked; a new contractor
         * needs its account picked again: it takes its only account, or the
         * window of its accounts opens.
         */
        async getTercero(destino) {
            const form = this.objForm;
            const [campo, nombre] = { tercero: ["thirdParty", "thirdPartyName"], supervisor: ["supervisor", "supervisorName"], cesion: ["assignee", "assigneeName"] }[destino];
            form[campo] = String(form[campo] ?? "").trim();
            form[nombre] = "";
            if (destino === "tercero") {
                form.bankAccount = "";
            }
            if (destino === "supervisor") {
                form.supervisorPost = "";
            }
            if (form[campo] === "") {
                return;
            }
            const objData = await post("tercero", { document: form[campo] });
            if (!objData.status) {
                await alerta(objData.msg, "warning");
                form[campo] = "";
                return;
            }
            form[nombre] = objData.nombre;
            if (destino === "supervisor") {
                form.supervisorPost = objData.cargo;
            }
            if (destino === "tercero") {
                if (objData.cuentas.length === 0) {
                    this.avisarSinCuentas();
                } else if (objData.cuentas.length === 1) {
                    form.bankAccount = objData.cuentas[0].number;
                } else {
                    this.abrirModal("banco");
                    this.arrModal = objData.cuentas;
                }
            }
        },

        /** Opens the contractor in Parametrización > Tesorería > Terceros, in another tab. */
        async editarTercero() {
            const documento = String(this.objForm.thirdParty ?? "").trim();
            if (documento === "" || this.objForm.thirdPartyName === "") {
                alerta("No hay tercero seleccionado.", "info");
                return;
            }
            const pestana = window.open("", "_blank");
            const objData = await post("tercero", { document: documento });
            if (!objData.status || !objData.id) {
                pestana?.close();
                alerta(objData.msg || "El tercero no existe.", "warning");
                return;
            }
            const url = base_url + "/parametrizacion/tesoreria/terceros/editar/" + objData.id;
            if (pestana) {
                pestana.location.href = url;
            } else {
                window.open(url, "_blank");
            }
        },

        async abrirCuentas() {
            if (this.blnBloqueado) {
                return;
            }
            if (this.objForm.thirdParty === "" || this.objForm.thirdPartyName === "") {
                alerta("Por favor, selecciona un tercero para visualizar los bancos disponibles.", "warning");
                return;
            }
            this.isLoading = true;
            const objData = await post("tercero", { document: this.objForm.thirdParty });
            this.isLoading = false;
            const cuentas = objData.status ? objData.cuentas : [];
            if (!cuentas.length) {
                this.avisarSinCuentas();
                return;
            }
            this.abrirModal("banco");
            this.arrModal = cuentas;
        },

        /** Tells that the contractor has no bank account and offers to edit it in Terceros. */
        async avisarSinCuentas() {
            const respuesta = await Swal.fire({
                icon: "warning",
                title: "El tercero no tiene cuenta bancaria",
                text: "Debe editar el tercero para agregarle una cuenta bancaria y luego escogerla aquí.",
                showCancelButton: true,
                confirmButtonText: "Editar tercero",
                cancelButtonText: "Cerrar",
            });
            if (respuesta.isConfirmed) {
                this.editarTercero();
            }
        },

        elegirCuenta(cuenta) {
            this.objForm.bankAccount = cuenta.number;
            this.strModal = "";
        },

        abrirArticulos() {
            if (this.blnBloqueado) {
                return;
            }
            this.abrirModal("articulo");
            this.strUnspsc = "";
            this.buscarArticulos(1);
        },

        async buscarArticulos(pagina = 1) {
            this.isLoading = true;
            this.mostrarPagina(await post("articulos", { text: this.strBuscarModal, unspsc: this.strUnspsc, per_page: POR_PAGINA, page: pagina }), pagina);
        },

        elegirArticulo(articulo) {
            Object.assign(this.objArticulo, { article_code: articulo.code, description: articulo.name, unit: articulo.unit });
            this.strModal = "";
        },

        crearArticulo() {
            window.open(base_url + "/almacen/recursos/articulo/crear", "_blank")?.focus();
        },

        /* Inventory template */

        descargarPlantilla() {
            enviarFormulario("plantilla-inventario", {});
        },

        async cargarPlantilla() {
            const archivo = this.$refs.plantilla?.files?.[0];
            if (!archivo) {
                alerta("Debe subir la plantilla.");
                return;
            }
            if (!archivo.name.toLowerCase().endsWith(".xlsx")) {
                alerta("El archivo es incorrecto; por favor, utiliza nuestra plantilla.");
                return;
            }
            const formData = new FormData();
            formData.append("file", archivo);
            this.isLoading = true;
            const objData = await post("cargar-inventario", formData);
            this.isLoading = false;
            if (!objData.status) {
                const filas = (objData.errores ?? []).map((fila) => "Fila " + fila.row + ": " + fila.errors.join(" ")).join("\n");
                Swal.fire({ icon: "error", title: objData.msg, text: filas, confirmButtonText: "Continuar", customClass: { htmlContainer: "text-left" } });
                return;
            }
            this.objForm.articles = objData.data;
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 2000 });
        },

        /* Files */

        elegirArchivo(clave, evento) {
            const archivo = evento.target.files?.[0];
            if (archivo) {
                archivosNuevos.set(clave, archivo);
            } else {
                archivosNuevos.delete(clave);
            }
            this.contarArchivos();
        },

        /** Queues the file picked for a document that takes many, with the name typed. */
        agregarPendiente(clave) {
            const referencia = this.$refs["archivo_" + clave];
            const input = Array.isArray(referencia) ? referencia[0] : referencia;
            const archivo = input?.files?.[0];
            const nombre = String(this.objNombresNuevos[clave] ?? "").trim();
            if (nombre === "" || !archivo) {
                alerta("Escriba el nombre del documento y escoja el archivo PDF.", "warning");
                return;
            }
            if (!archivo.name.toLowerCase().endsWith(".pdf")) {
                alerta("El archivo debe ser un PDF.", "warning");
                return;
            }
            this.objPendientes[clave] = [...(this.objPendientes[clave] ?? []), { name: nombre, file: Vue.markRaw(archivo) }];
            this.objNombresNuevos[clave] = "";
            input.value = "";
            this.contarArchivos();
        },

        quitarPendiente(clave, index) {
            this.objPendientes[clave].splice(index, 1);
            this.contarArchivos();
        },

        /** d/m/Y H:i of a stored date or date and time. */
        fechaHora(valor) {
            if (!valor) {
                return "—";
            }
            const [fecha, hora] = String(valor).split(" ");
            return fechaDmy(fecha) + (hora ? " " + hora.slice(0, 5) : "");
        },

        /**
         * Deletes (it can be restored from the history) or restores a stored
         * file after confirming; it takes effect at once, not on save.
         */
        async cambiarArchivo(accion, documento, archivo) {
            if (this.blnBloqueado || !this.intId) {
                return;
            }
            const eliminar = accion === "eliminar";
            const confirmacion = await Swal.fire({
                icon: eliminar ? "warning" : "question",
                title: eliminar ? "¿Eliminar el archivo?" : "¿Restaurar el archivo?",
                text: documento.label + ": " + archivo.name + (eliminar ? ". Podrá restaurarlo desde el historial." : "."),
                showCancelButton: true,
                confirmButtonColor: eliminar ? "#d33" : undefined,
                confirmButtonText: eliminar ? "Sí, eliminar" : "Sí, restaurar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await post(eliminar ? "eliminar-archivo" : "restaurar-archivo", { id: this.intId, file: archivo.file });
            this.isLoading = false;
            if (!objData.status) {
                alerta(objData.msg);
                return;
            }
            this.objArchivos = objData.documentos;
            this.arrHistorial = objData.historial;
            Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1800 });
        },

        contarArchivos() {
            this.intNuevosArchivos = archivosNuevos.size + Object.values(this.objPendientes).reduce((suma, lista) => suma + lista.length, 0);
        },

        limpiarArchivos() {
            archivosNuevos.clear();
            this.objPendientes = {};
            this.objNombresNuevos = {};
            this.intNuevosArchivos = 0;
            this.intArchivos++;
        },

        /* Saving */

        async save() {
            if (this.blnBloqueado) {
                return;
            }
            const form = this.objForm;
            const conAlmacen = form.goesToWarehouse === "S";
            const formData = new FormData();
            const campos = {
                id: this.intId,
                date: form.date,
                start_date: form.startDate,
                cdp: form.cdp,
                is_addition: form.isAddition ? "1" : "0",
                principal_id: form.principalId,
                is_reserve: form.isReserve ? "1" : "0",
                government_type: form.governmentType,
                secop_type: form.secopType,
                document_type: form.documentType,
                contract_type: form.contractType,
                contract_number: form.contractNumber,
                act_number: form.actNumber,
                act_date: form.actDate,
                purpose: form.purpose,
                third_party: form.thirdParty,
                bank_account: form.bankAccount,
                supervisor: form.supervisor,
                assignee: form.assignee,
                value: form.value,
                months: form.months,
                days: form.days,
                guarantees: form.guarantees,
                payment_terms: form.paymentTerms,
                secop_url: form.secopUrl,
                secop_code: form.secopCode,
                goes_to_warehouse: form.goesToWarehouse,
                /* Only the list of the chosen kind is saved. */
                items: JSON.stringify(conAlmacen ? form.articles : form.items),
            };
            Object.entries(campos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            archivosNuevos.forEach((archivo, clave) => formData.append(clave, archivo));
            Object.entries(this.objPendientes).forEach(([clave, lista]) => lista.forEach((pendiente) => {
                formData.append(clave + "[]", pendiente.file);
                formData.append(clave + "_names[]", pendiente.name);
            }));

            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Está seguro de guardar?",
                showCancelButton: true,
                confirmButtonText: "Sí, guardar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await post(this.intId ? "actualizar" : "guardar", formData);
            this.isLoading = false;
            if (!objData.status) {
                alerta(objData.msg);
                return;
            }
            const avisos = objData.avisos ?? [];
            await Swal.fire({
                icon: avisos.length ? "warning" : "success",
                title: objData.msg,
                text: avisos.length ? "No se guardaron estos archivos: " + avisos.join(" ") : "",
                showConfirmButton: avisos.length > 0,
                timer: avisos.length ? undefined : 1500,
            });
            if (!this.intId) {
                permitirSalida();
                window.location.href = urlBase + "editar/" + objData.id;
                return;
            }
            this.getDatos();
        },

        async irA(id) {
            if (!id || !(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            permitirSalida();
            window.location.href = urlBase + "editar/" + id;
        },

        /** Warns that printouts show the saved registration; false when the user cancels. */
        async avisarGuardado() {
            if (!this.hayCambios) {
                return true;
            }
            const respuesta = await Swal.fire({
                icon: "info",
                title: "Hay cambios sin guardar",
                text: "El documento muestra los datos guardados. Guarde primero si quiere incluir los cambios.",
                showCancelButton: true,
                confirmButtonText: "Usar lo guardado",
                cancelButtonText: "Cancelar",
            });
            return respuesta.isConfirmed;
        },

        async pdf() {
            if (this.intId && (await this.avisarGuardado())) {
                enviarFormulario("pdf", { id: this.intId });
            }
        },

        /**
         * Downloads the minuta or the start record without opening a tab;
         * when the server refuses (no template uploaded) shows why.
         */
        async descargarDocumento(ruta) {
            if (!(await this.avisarGuardado())) {
                return;
            }
            const formData = new FormData();
            formData.append("id", this.intId);
            this.isLoading = true;
            try {
                const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
                const tipo = response.headers.get("Content-Type") || "";
                if (!response.ok || !tipo.includes("officedocument")) {
                    const objData = tipo.includes("application/json") ? await response.json() : {};
                    alerta(objData.msg || "No se pudo generar el documento, intente de nuevo.");
                    return;
                }
                /* Header values arrive byte by byte as Latin-1; the file name is UTF-8. */
                const cabecera = (response.headers.get("Content-Disposition") || "").match(/filename="([^"]+)"/)?.[1];
                const nombre = cabecera ? new TextDecoder().decode(Uint8Array.from(cabecera, (c) => c.charCodeAt(0))) : "documento.docx";
                const enlace = document.createElement("a");
                enlace.href = window.URL.createObjectURL(await response.blob());
                enlace.download = nombre;
                document.body.appendChild(enlace);
                enlace.click();
                enlace.remove();
                window.URL.revokeObjectURL(enlace.href);
            } catch (error) {
                alerta("No se pudo generar el documento, intente de nuevo.");
            } finally {
                this.isLoading = false;
            }
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
