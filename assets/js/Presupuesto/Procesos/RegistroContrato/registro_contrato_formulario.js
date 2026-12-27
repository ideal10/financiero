/**
 * Presupuesto > Registro de contratos > Crear y Editar: el formulario en cinco
 * pasos y, ya guardado, el PDF, la minuta, el acta de inicio, las adiciones y la
 * anulación. Los datos vienen de RegistroContratoController (ver
 * docs/es/presupuesto/registro-contrato.md). Lo que se busca en ventanas, los
 * items y los anexos están en registro_contrato_ventanas.js, _items.js y _anexos.js.
 */
import { ElegirFecha } from "../../../Components/elegir_fecha.js";
import { SelectorTercero } from "../../../Components/selector_tercero.js";
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import { pasosFormulario } from "../../../utils/pasos_formulario.js";
import { enMiles } from "../SolicitudCdp/solicitud_cdp_comun.js";
import { anexos } from "./registro_contrato_anexos.js";
import { alerta, enTexto, enviarFormulario, estados, fechaDmy, formatNumber, post, urlBase } from "./registro_contrato_comun.js";
import { items } from "./registro_contrato_items.js";
import { NO_APLICA, ventanas } from "./registro_contrato_ventanas.js";

const PASOS = [
    { nombre: "Contrato", ayuda: "Escoja el CDP: trae el objeto, el valor y los datos de su solicitud. Complete el contrato o acto y el SECOP." },
    { nombre: "Contratista y pago", ayuda: "Escoja el contratista, su cuenta y el supervisor; después, el valor, el plazo y la forma de pago." },
    { nombre: "Items", ayuda: "Diga si lo contratado ingresa al almacén y agregue los items o artículos. Puede guardar sin ellos." },
    { nombre: "Anexos", ayuda: "Adjunte los documentos que ya tenga, por etapa. Los demás se agregan después." },
    { nombre: "Revisar", ayuda: "Revise el registro completo y guarde. El PDF, la minuta y el acta usan lo guardado." },
];
const [CONTRATO, CONTRATISTA, ITEMS] = [1, 2, 3];

const porPasos = pasosFormulario(PASOS);

const ACTO = 2;

/**
 * La fecha de terminación, como la calcula PlazoContrato en el servidor: suma los
 * meses enteros (un día que no existe pasa al mes siguiente) y la fracción como
 * round(fracción × 30,44) días, y termina el día anterior.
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

const conTexto = (valor) => String(valor ?? "").trim() !== "";

const app = {
    mixins: [porPasos, ventanas, items, anexos],
    data() {
        return {
            isLoading: false,
            isCargado: false,
            strError: "",
            intId: 0,
            intNumero: 0,
            strVigencia: "",
            strEstado: "",
            strHoy: "",
            objVecinos: { previous: null, next: null },
            isEditable: true,
            estados,
            arrTiposGobernacion: [],
            arrTiposSecop: [],
            arrTiposContrato: [],
            arrAreas: [],
            arrDocumentos: [],
            objForm: formVacio(""),
            strGuardado: "",
            strValor: "",
            arrAdiciones: [],
        };
    },
    computed: {
        isActo() {
            return Number(this.objForm.documentType) === ACTO;
        },
        /** Un contrato que no es reserva pide su número y su código SECOP. */
        isContratoExigido() {
            return !this.isActo && !this.objForm.isReserve;
        },
        /** Un registro guardado no cambia de vigencia. */
        strFechaMinima() {
            return this.intId ? this.strVigencia + "-01-01" : "";
        },
        strFechaMaxima() {
            return this.intId ? this.strVigencia + "-12-31" : "";
        },
        strFechaTerminacion() {
            return fechaTerminacion(this.objForm.startDate, this.objForm.months, this.objForm.days);
        },
        strDuracion() {
            const { months, days } = this.objForm;
            const partes = [Number(months) > 0 && months + (Number(months) === 1 ? " mes" : " meses"), Number(days) > 0 && days + (Number(days) === 1 ? " día" : " días")];
            return partes.filter(Boolean).join(" y ") || "—";
        },
        strPaa() {
            const { procurementPlan: plan, procurementMethod: modalidad } = this.objForm;
            if (!conTexto(plan)) {
                return "";
            }
            return plan === NO_APLICA ? "Sin plan de adquisiciones" : ["PAA " + plan, modalidad].filter(conTexto).join(" · ");
        },
        /** El enlace de SECOP, solo si es una dirección web. */
        strUrlSecop() {
            return /^https?:\/\//i.test(this.objForm.secopUrl.trim()) ? this.objForm.secopUrl.trim() : "";
        },
        urlCdp() {
            return base_url + "/presupuesto/procesos/cdp/ver/" + this.objForm.cdp + "?vigencia=" + this.objForm.cdpFiscalYear;
        },
        totalAdiciones() {
            return this.arrAdiciones.reduce((suma, adicion) => suma + adicion.value, 0);
        },
        hayCambios() {
            return this.isEditable && this.isCargado && (huella(this.objForm) !== this.strGuardado || this.intNuevosArchivos > 0);
        },
        /** Lo que hace falta para guardar (RegistroContratoForm::check()); el servidor lo vuelve a revisar. */
        requisitos() {
            const f = this.objForm;
            return [
                { paso: CONTRATO, nombre: "CDP", listo: Number(f.cdp) > 0 },
                { paso: CONTRATO, nombre: "Fecha de registro", listo: conTexto(f.date) },
                f.isAddition && { paso: CONTRATO, nombre: "Registro principal de la adición", listo: Number(f.principalId) > 0 },
                this.isContratoExigido && { paso: CONTRATO, nombre: "Número de contrato", listo: conTexto(f.contractNumber) },
                { paso: CONTRATO, nombre: "Objeto", listo: conTexto(f.purpose) },
                this.isContratoExigido && { paso: CONTRATO, nombre: "Código SECOP", listo: conTexto(f.secopCode) },
                { paso: CONTRATISTA, nombre: "Contratista", listo: conTexto(f.thirdParty) },
            ].filter(Boolean);
        },
        arrFaltantes() {
            return this.requisitos.filter((requisito) => !requisito.listo);
        },
        /** Lo que conviene llenar y el servidor no exige. */
        strSinLlenar() {
            const f = this.objForm;
            return [
                [this.isActo && !conTexto(f.actNumber), "número del acto"],
                [this.isActo && !f.actDate, "fecha del acto"],
                [!f.bankAccount, "cuenta bancaria"],
                [!f.supervisor, "supervisor"],
                [!(Number(f.value) > 0), "valor"],
                [!(Number(f.months) > 0 || Number(f.days) > 0), "duración"],
                [!conTexto(f.paymentTerms), "forma de pago"],
                [!this.listaItems.length, this.isAlmacen ? "artículos" : "items"],
            ].filter(([vacio]) => vacio).map(([, nombre]) => nombre).join(", ");
        },
        /** Lo que dice cada paso debajo de su nombre. */
        resumenes() {
            const f = this.objForm;
            const cuantos = this.listaItems.length;
            const palabra = this.isAlmacen ? "artículo" : "item";
            return [
                f.cdp ? "CDP " + f.cdp + (!this.isActo && f.contractNumber ? " · " + f.contractNumber : "") : "Sin CDP",
                f.thirdPartyName || "Sin contratista",
                cuantos ? cuantos + " " + palabra + (cuantos === 1 ? "" : "s") : "Opcional",
                this.intNuevosArchivos ? this.intNuevosArchivos + " sin guardar" : this.intConArchivo ? this.intConArchivo + " con archivo" : "Opcional",
                this.hayCambios ? "Cambios sin guardar" : this.intId ? "Guardado" : "Sin guardar",
            ];
        },
    },
    async mounted() {
        this.intId = Number(this.$refs.intId.value) || 0;
        protegerSalida(() => this.hayCambios);
        if (!(await this.getDatosIniciales())) {
            return;
        }
        if (this.intId) {
            await this.getDatos();
        } else {
            this.marcarGuardado();
            this.isCargado = true;
        }
    },
    methods: {
        fechaDmy,

        /** "documento - nombre" o una raya. */
        persona(documento, nombre) {
            return [documento, nombre].filter(conTexto).join(" - ") || "—";
        },

        nombreDe(lista, campo, valor, nombre) {
            return lista.find((opcion) => String(opcion[campo]) === String(valor))?.[nombre] ?? "—";
        },

        marcarGuardado() {
            this.strGuardado = huella(this.objForm);
        },

        /**
         * Al crear se avanza en orden. Uno guardado se recorre libremente: a muchos
         * de los anteriores les falta un dato, y Revisar tiene la minuta y el acta.
         */
        irPaso(paso) {
            if (this.isLineaSinAgregar && this.intPaso <= ITEMS && paso > ITEMS) {
                this.mostrarPaso(ITEMS);
                alerta("Escribió " + (this.isAlmacen ? "un artículo" : "un item") + " y no lo ha agregado. Agréguelo o borre lo escrito.", "warning");
                return;
            }
            if (this.intId) {
                this.isFaltaVisible = false;
                this.mostrarPaso(paso);
                return;
            }
            porPasos.methods.irPaso.call(this, paso);
        },

        async getDatosIniciales() {
            const objData = await post("datos-iniciales");
            if (!objData.status) {
                this.strError = objData.msg;
                return false;
            }
            this.strHoy = objData.hoy;
            this.arrTiposGobernacion = objData.tipos_gobernacion;
            this.arrTiposSecop = objData.tipos_secop;
            this.arrTiposContrato = objData.tipos_contrato;
            this.arrAreas = objData.areas;
            this.arrDocumentos = objData.documentos;
            this.objForm = formVacio(objData.hoy);
            return true;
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
            this.isEditable = Boolean(objData.puede_guardar);
            this.arrAdiciones = r.additions;
            this.objArchivos = objData.documentos;
            this.arrHistorial = objData.historial ?? {};
            // Solo los campos del formulario; los números que se escriben van como texto.
            const guardado = Object.fromEntries(Object.keys(formVacio("")).filter((campo) => campo in r).map((campo) => [campo, r[campo]]));
            this.objForm = {
                ...formVacio(""),
                ...guardado,
                cdpFiscalYear: r.fiscalYear,
                value: String(r.value ?? ""),
                months: String(r.months ?? ""),
                days: String(r.days ?? ""),
                goesToWarehouse: r.goesToWarehouse ? "S" : "N",
            };
            this.strValor = enTexto(this.objForm.value);
            this.limpiarArchivos();
            this.marcarGuardado();
            this.abrirEnRevisar();
            this.isCargado = true;
        },

        escribirValor(evento) {
            this.strValor = enMiles(evento);
            this.objForm.value = this.strValor.replace(/,/g, "");
        },

        // ---------- Guardar y anular ----------

        /** Desde cualquier paso, primero lleva a revisar o a lo que falta. */
        async save() {
            if (this.isLoading || !this.isCargado || !this.isEditable) {
                return;
            }
            if (!this.isUltimoPaso) {
                this.irPaso(PASOS.length);
                return;
            }
            if (this.arrFaltantes.length) {
                this.mostrarPaso(this.arrFaltantes[0].paso);
                this.isFaltaVisible = true;
                return;
            }
            if (!this.hayCambios) {
                alerta("No hay cambios para guardar.", "info");
                return;
            }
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
            const objData = await post(this.intId ? "actualizar" : "guardar", this.datosParaGuardar());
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

        /** Lo que lee RegistroContratoForm::fromInput(), con los archivos nuevos. */
        datosParaGuardar() {
            const form = this.objForm;
            const formData = new FormData();
            Object.entries({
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
                items: JSON.stringify(this.listaItems),
            }).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            this.adjuntarArchivos(formData);
            return formData;
        },

        async anular() {
            if (!this.isCargado || this.isLoading) {
                return;
            }
            if (this.strEstado !== "S") {
                alerta(this.strEstado === "N" ? "El registro ya está anulado." : "El registro ya tiene RP y no se puede anular.", "info");
                return;
            }
            if (!(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            const confirmacion = await Swal.fire({
                icon: "warning",
                title: `¿Anular el registro ${this.intNumero} de ${this.strVigencia}?`,
                text: this.objForm.isAddition ? "También deja de ser una adición del registro " + this.objForm.principalNumber + "." : "Su CDP queda libre para otro registro.",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                confirmButtonText: "Sí, anular",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await post("anular", { id: this.intId });
            this.isLoading = false;
            if (!objData.status) {
                alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 2000 });
            this.getDatos();
        },

        async irA(id) {
            if (!id || !(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            permitirSalida();
            window.location.href = urlBase + "editar/" + id;
        },

        // ---------- PDF, minuta y acta ----------

        /** Avisa que los documentos muestran lo guardado; false si se cancela. */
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
         * Descarga la minuta o el acta de inicio sin abrir otra pestaña; si el
         * servidor no puede (falta la plantilla), dice por qué.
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
                // El encabezado llega byte a byte como Latin-1 y el nombre está en UTF-8.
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
App.component("elegir-fecha", ElegirFecha);
App.component("estado-formulario", EstadoFormulario);
App.component("selector-tercero", SelectorTercero);
App.mount("#myapp");
