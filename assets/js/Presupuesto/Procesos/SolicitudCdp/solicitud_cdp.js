/**
 * Presupuesto > Solicitud de CDP: Crear y Ver (docs/es/presupuesto/solicitud-cdp.md).
 * Ver muestra los mismos pasos de Crear, abiertos en Revisar, mientras la
 * solicitud esté pendiente y sin CDP; después solo cambia la fecha, el objeto y
 * las vigencias futuras. Un contrato necesita el certificado del plan de
 * adquisiciones (Almacén); si es de inversión se recomiendan los de proyecto
 * (Planeación), que ya traen sus rubros, y seguir sin ellos hay que aceptarlo.
 * Un acto administrativo no los exige. El PDF lo imprime solicitudCdpPdf.php con los
 * campos de la solicitud guardada, no con lo que hay en pantalla.
 */
import Button from "../../../Components/button.js";
import { ElegirFecha } from "../../../Components/elegir_fecha.js";
import { ymd } from "../../../utils/buscador.js";
import { EstadoFormulario, confirmarDescartar, huella, permitirSalida, protegerSalida } from "../../../utils/cambios_sin_guardar.js";
import { pasosFormulario } from "../../../utils/pasos_formulario.js";
import {
    EditorLineas, TIPOS_CONTRATO, TIPOS_PRESUPUESTO, VigenciasFuturas, alerta, claveRubro, conTipoGasto, dmy, estaIncompleta, formatNumber,
    lineaDesdeServidor, lineaParaServidor, post, round2, urlBase, vencimiento,
} from "./solicitud_cdp_comun.js";

/** Los pasos del formulario, con lo que se hace en cada uno. */
const PASOS = [
    { nombre: "Soporte", ayuda: "Diga con qué se soporta y de qué presupuesto sale. Un contrato necesita el certificado del plan de adquisiciones; si es de inversión, se recomiendan los de proyecto." },
    { nombre: "Rubros", ayuda: "El valor de la solicitud es la suma de sus rubros. En los que vienen de un certificado falta escoger la cuenta CCPET y el CPC." },
    { nombre: "Solicitante", ayuda: "Diga quién solicita y para qué. Se copian de los certificados y se pueden cambiar." },
    { nombre: "Revisar y guardar", ayuda: "Revise los datos antes de guardar. Para corregir, haga clic en el paso. El número se asigna al guardar." },
];

const ESTADOS = {
    S: { nombre: "Pendiente de CDP", clase: "badge-warning" },
    A: { nombre: "Con CDP", clase: "badge-success" },
    N: { nombre: "Anulada", clase: "badge-danger" },
};

const solicitudVacia = () => ({
    request_date: ymd(new Date()), area: "", procurement_certificate: "", budget_type: "", expense_type: "", sector: "", document_type: "1",
    contract_type: "", act_number: "", act_date: "", purpose: "",
});
const vigenciasVacias = () => ({ agreement_number: "", agreement_purpose: "", lines: [] });
const vigenciasDesdeServidor = (futuras) => ({
    agreement_number: futuras.agreementNumber,
    agreement_purpose: futuras.agreementPurpose,
    lines: futuras.lines.map((l) => ({ ...l, value: Number(l.value) })),
});
const sumaDe = (lineas) => round2(lineas.reduce((suma, l) => suma + Number(l.value), 0));
/** Sin tildes ni mayúsculas, para que "via" encuentre "VÍA". */
const normalizar = (texto) => String(texto).normalize("NFD").replace(/\p{M}/gu, "").toLowerCase();

const App = Vue.createApp({
    components: { EditorLineas, VigenciasFuturas, EstadoFormulario, ElegirFecha, "app-button": Button },
    mixins: [pasosFormulario(PASOS)],
    data() {
        return {
            isCargado: false,
            isLoading: false,
            strError: "",
            strVigencia: "",
            strNumero: "",
            /** La guardada, de SolicitudCdpQuery::find(); null al crear. */
            objGuardada: null,
            /** Se puede cambiar toda (al crear, o pendiente y sin CDP) o solo la fecha, el objeto y las vigencias futuras. */
            isEditable: true,
            isParcial: false,
            strMotivoRubros: "",
            objAnulacion: null,

            objSolicitud: solicitudVacia(),
            arrLineas: [],
            objVigencias: vigenciasVacias(),
            strGuardado: "",
            /** Los certificados de proyecto agregados (CertificadoParaSolicitud::toArray()). */
            arrCertificados: [],
            /** El del plan de adquisiciones (CertificadoPaaParaSolicitud::toArray()); null sin escoger. */
            objCertificadoPaa: null,
            objCatalogos: { areas: [], detalles_sectoriales: [], sectoriales_gasto: [], politicas_publicas: [], entidad: {} },
            arrTiposGasto: [],
            strNombreSector: "",
            strFechaMinima: "",
            strFechaMaxima: "",
            isFuturasAbierto: false,

            strModal: "",
            arrModal: [],
            strBuscarModal: "",
            strFiltroModal: "disponible",
            /** Cambia para volver a dibujar la lista si el usuario no confirma el cambio: la de la librería se queda con lo que él marcó. */
            intPresupuesto: 0,
            /** Los id marcados para agregar. */
            arrMarcados: [],

            estados: ESTADOS,
            tiposPresupuesto: TIPOS_PRESUPUESTO,
            tiposContrato: TIPOS_CONTRATO,
        };
    },
    computed: {
        formulario() {
            return [this.objSolicitud, this.arrLineas, this.objVigencias];
        },
        hayCambios() {
            return (this.isEditable || this.isParcial) && this.isCargado && huella(this.formulario) !== this.strGuardado;
        },
        requiereTipoGasto() {
            return conTipoGasto(this.objSolicitud.budget_type);
        },
        /** Solo los rubros de inversión salen de un certificado de proyecto. */
        admiteCertificados() {
            return ["", "2", "3"].includes(this.objSolicitud.budget_type);
        },
        totalLineas() {
            return sumaDe(this.arrLineas);
        },
        totalFuturas() {
            return sumaDe(this.objVigencias.lines);
        },
        /** El guardado mientras no cambie la fecha; si cambia, el que quedaría. */
        strVencimiento() {
            return this.objGuardada?.requestDate === this.objSolicitud.request_date ? this.objGuardada.expiryDate : vencimiento(this.objSolicitud.request_date);
        },
        isContrato() {
            return this.objSolicitud.document_type === "1";
        },
        /** El código del plan de una solicitud anterior a los certificados, que solo guardó eso. */
        strPaaSinCertificado() {
            const plan = this.objGuardada?.procurement;
            return plan?.id && !this.objGuardada.procurementCertificate ? `${plan.code} - ${plan.description}` : "";
        },
        /** Los rubros de inversión de la vigencia actual, que en un contrato deberían salir de un certificado de proyecto (RequisitosContrato). */
        lineasPorCertificar() {
            return this.arrLineas.filter((l) => l.program !== "" && String(l.expense_validity) === "1");
        },
        /** Lo que le falta al certificado del plan para cubrir la solicitud; se puede seguir si se acepta al guardar. */
        faltantePaa() {
            return this.isContrato && this.objCertificadoPaa ? Math.max(0, round2(this.totalLineas - this.objCertificadoPaa.available)) : 0;
        },
        strMenorValor() {
            const paa = this.objCertificadoPaa;
            return this.faltantePaa > 0 ? `El plan de adquisiciones está por menor valor: al certificado ${paa.number} le quedan $${formatNumber(paa.available)} y se piden $${formatNumber(this.totalLineas)}. Faltan $${formatNumber(this.faltantePaa)}.` : "";
        },
        lineasSinCertificado() {
            return this.lineasPorCertificar.filter((l) => !l.certificate);
        },
        /** En un contrato se puede seguir sin el certificado de proyecto si se acepta al guardar. */
        strSinCertificado() {
            const sueltos = this.isContrato ? this.lineasSinCertificado : [];
            return sueltos.length ? `${sueltos.length === 1 ? "Un rubro de inversión no sale" : sueltos.length + " rubros de inversión no salen"} de un certificado del banco de proyectos: $${formatNumber(sumaDe(sueltos))} sin certificar.` : "";
        },
        /** Lo que hace falta para empezar a contratar: los dos certificados y el CDP de esta solicitud. */
        requisitosContrato() {
            const paa = this.objCertificadoPaa;
            const deInversion = this.lineasPorCertificar.length > 0;
            const cdp = this.objGuardada?.cdp;
            const sinProyecto = this.lineasSinCertificado.length;
            return [
                {
                    nombre: "Está en el plan anual de adquisiciones", listo: paa !== null,
                    detalle: paa ? `Certificado ${paa.number} del ${dmy(paa.date)}${this.faltantePaa > 0 ? `. Por menor valor: faltan $${formatNumber(this.faltantePaa)}` : ""}` : this.strPaaSinCertificado ? `Sin certificado amarrado. Código del plan: ${this.strPaaSinCertificado}` : "Falta el certificado del plan",
                },
                {
                    nombre: "Está en el banco de proyectos", listo: !sinProyecto,
                    detalle: !deInversion ? "No aplica: no es de inversión" : sinProyecto ? `${sinProyecto === 1 ? "Un rubro no sale" : sinProyecto + " rubros no salen"} de un certificado de proyecto`
                        : `Certificado ${this.arrCertificados.filter((c) => this.lineasDe(c).length).map((c) => c.number).join(", ")}`,
                },
                { nombre: "Tiene disponibilidad presupuestal", listo: Boolean(cdp), detalle: cdp ? `CDP ${cdp} de ${this.objGuardada.fiscalYear}` : "Falta que Presupuesto expida el CDP de esta solicitud" },
            ];
        },
        /** Las que ya tienen CDP y son anteriores a los certificados no dicen de cuál salieron: no hay qué verificar. */
        muestraRequisitos() {
            const guardada = this.objGuardada;
            return this.isContrato && guardada?.status !== "N" && !(guardada?.cdp && !guardada.procurementCertificate);
        },
        isListaParaContratar() {
            return this.requisitosContrato.every((requisito) => requisito.listo);
        },
        /** Las listas de los campos, como las reciben los componentes de la librería. */
        opcionesSoporte() {
            return [
                { value: "1", label: "Contrato", description: "Necesita el certificado del plan de adquisiciones; si es de inversión, se recomienda el de proyecto" },
                { value: "2", label: "Acto administrativo", description: "No exige esos certificados" },
            ];
        },
        opcionesContrato() {
            return Object.entries(this.tiposContrato).map(([value, label]) => ({ value, label }));
        },
        opcionesPresupuesto() {
            return Object.entries(this.tiposPresupuesto).map(([value, label]) => ({ value, label }));
        },
        opcionesGasto() {
            return this.arrTiposGasto.map((tipo) => ({ value: tipo.code, label: `${tipo.code} - ${tipo.name}` }));
        },
        opcionesArea() {
            return this.arrAreas.map((area) => ({ value: String(area.code), label: area.name }));
        },
        columnasPaa() {
            const pesos = (valor) => "$" + formatNumber(valor);
            return [
                { key: "number", label: "Certificado", align: "center", width: "1%" },
                { key: "plan_code", label: "Código del plan", align: "center", width: "1%" },
                { key: "purpose", label: "Objeto" },
                { key: "in_charge", label: "Responsable" },
                { key: "value", label: "Certificado por", align: "right", width: "1%", nowrap: true, format: pesos },
                { key: "available", label: "Por solicitar", align: "right", width: "1%", nowrap: true, format: pesos },
            ];
        },
        /** Las activas y, al editar, la que ya tiene aunque no lo esté. */
        arrAreas() {
            const { areas } = this.objCatalogos;
            const guardada = this.objGuardada;
            return !guardada || areas.some((area) => String(area.code) === guardada.areaCode) ? areas : [...areas, { code: guardada.areaCode, name: guardada.areaName }];
        },
        strNombreArea() {
            return this.arrAreas.find((area) => String(area.code) === String(this.objSolicitud.area))?.name ?? "";
        },
        strNombreGasto() {
            const codigo = this.objSolicitud.expense_type;
            const nombre = this.arrTiposGasto.find((tipo) => tipo.code === codigo)?.name ?? (this.objGuardada?.expenseType === codigo ? this.objGuardada.expenseTypeName : "");
            return codigo ? `${codigo} - ${nombre}` : "";
        },
        strSector() {
            const { sector } = this.objSolicitud;
            return sector && this.strNombreSector ? `${sector} - ${this.strNombreSector}` : sector;
        },
        hayFuturas() {
            return this.objVigencias.lines.length > 0 || this.objVigencias.agreement_number.trim() !== "" || this.objVigencias.agreement_purpose.trim() !== "";
        },
        /** Lo que hace falta para guardar, con el paso en que se corrige; el servidor lo revisa otra vez. */
        requisitos() {
            const s = this.objSolicitud;
            const certificadoNuevo = this.arrCertificados.find((certificado) => this.lineasDe(certificado).length > 0 && s.request_date < certificado.date);
            const paa = this.isContrato ? this.objCertificadoPaa : null;
            const lista = [
                ...(this.isContrato ? [{ paso: 1, nombre: "certificado del plan de adquisiciones", listo: paa !== null }] : []),
                { paso: 1, nombre: "fecha", listo: s.request_date !== "" },
                { paso: 1, nombre: "tipo de presupuesto", listo: s.budget_type !== "" },
                { paso: 2, nombre: "al menos un rubro", listo: this.arrLineas.length > 0 },
                { paso: 3, nombre: "área solicitante", listo: s.area !== "" },
                { paso: 3, nombre: "objeto", listo: s.purpose.trim() !== "" },
            ];
            const pendientes = [
                [1, "tipo de gasto", this.requiereTipoGasto && s.expense_type === ""],
                [1, `una fecha desde el ${dmy(paa?.date)}, la del certificado ${paa?.number} del plan`, paa !== null && s.request_date < paa.date],
                [1, `una fecha desde el ${dmy(certificadoNuevo?.date)}, la del certificado de proyecto ${certificadoNuevo?.number}`, certificadoNuevo !== undefined],
                [2, "completar la cuenta CCPET de cada rubro", this.arrLineas.some(estaIncompleta)],
                [2, "valor en cada rubro", this.arrLineas.some((l) => !(l.value > 0))],
                [1, "tipo de contrato", this.isContrato && !Number(s.contract_type)],
                [1, "número y fecha del acto", !this.isContrato && (String(s.act_number).trim() === "" || s.act_date === "")],
            ];
            return [...lista, ...pendientes.filter(([, , falta]) => falta).map(([paso, nombre]) => ({ paso, nombre, listo: false }))];
        },
        resumenes() {
            const soporte = this.isContrato ? (this.objCertificadoPaa ? `Contrato · PAA ${this.objCertificadoPaa.number}` : "") : "Acto administrativo";
            const presupuesto = this.tiposPresupuesto[this.objSolicitud.budget_type];
            return [
                [soporte, presupuesto].filter(Boolean).join(" · ") || "Con qué y de qué presupuesto",
                this.arrLineas.length ? `${this.arrLineas.length} · $${formatNumber(this.totalLineas)}` : "Cuánto y de qué rubros",
                this.strNombreArea || "Quién solicita y para qué",
                "Resumen de la solicitud",
            ];
        },
        strAyuda() {
            return this.objGuardada && this.isUltimoPaso ? "Puede cambiarla mientras no tenga CDP: haga clic en el paso que quiere corregir." : this.strAyudaPaso;
        },
        /** Lo que conviene saber antes de guardar, pero no lo impide. */
        avisos() {
            const sueltos = this.isContrato ? 0 : this.arrLineas.filter((l) => l.program !== "" && !l.certificate).length;
            const paa = this.isContrato ? this.objCertificadoPaa : null;
            return [
                paa?.similar.length && `El certificado ${paa.number} del plan de adquisiciones ${this.textoParecidasPaa(paa)}.`,
                sueltos && `${sueltos === 1 ? "Un rubro de inversión no sale" : sueltos + " rubros de inversión no salen"} de un certificado de proyecto. La solicitud se puede guardar, pero no quedará amarrada a él.`,
                ...this.arrCertificados.filter((certificado) => certificado.similar.length).map((certificado) => `El certificado de proyecto ${certificado.number} ${this.textoParecidas(certificado)}.`),
            ].filter(Boolean);
        },
        urlCdp() {
            return base_url + "/presupuesto/procesos/cdp/ver/" + this.objGuardada.cdp + "?vigencia=" + this.objGuardada.fiscalYear;
        },

        // ---------- Las ventanas de certificados: del plan y de proyecto ----------

        certificadosBuscados() {
            const palabras = normalizar(this.strBuscarModal).split(/\s+/).filter(Boolean);
            return this.arrModal.filter((fila) => palabras.every((palabra) => fila.busqueda.includes(palabra)));
        },
        certificadosFiltrados() {
            return this.certificadosBuscados.filter((fila) => this.strFiltroModal === "" || this.grupoDe(fila) === this.strFiltroModal);
        },
        opcionesModal() {
            const contar = (grupo) => this.certificadosBuscados.filter((fila) => this.grupoDe(fila) === grupo).length;
            return [
                { valor: "disponible", nombre: "Por solicitar", count: contar("disponible") },
                { valor: "parecido", nombre: "Parece ya solicitado", count: contar("parecido") },
                { valor: "solicitado", nombre: "Ya solicitado", count: contar("solicitado") },
                { valor: "", nombre: "Todos", count: this.certificadosBuscados.length },
            ];
        },
        /** Cuenta también los marcados que la búsqueda no deja ver. */
        textoMarcados() {
            const cantidad = this.arrMarcados.length;
            if (cantidad === 0) {
                return "Ningún certificado marcado";
            }
            const ocultos = this.arrMarcados.filter((id) => !this.certificadosFiltrados.some((fila) => fila.id === id)).length;
            return `${cantidad} ${cantidad === 1 ? "marcado" : "marcados"}${ocultos ? ` (${ocultos} fuera de esta búsqueda)` : ""}`;
        },
    },
    async mounted() {
        protegerSalida(() => this.hayCambios);
        this.strVigencia = this.$refs.vigencia?.value ?? "";
        this.strNumero = this.$refs.consecutivo?.value ?? "";
        const [catalogos] = await Promise.all([post("datos-iniciales"), this.strNumero === "" ? null : this.getDatos()]);
        if (!catalogos.status) {
            this.strError = catalogos.msg;
            return;
        }
        this.objCatalogos = catalogos;
        if (this.strNumero !== "") {
            return;
        }
        this.strVigencia = catalogos.vigencia;
        this.strFechaMinima = catalogos.fecha_minima ?? "";
        this.strGuardado = huella(this.formulario);
        this.isCargado = true;
        const certificado = Number(this.$refs.certificado.value);
        if (certificado > 0 && (await this.leerCertificados())) {
            await this.agregarCertificados([certificado]);
        }
        const certificadoPaa = Number(this.$refs.certificadoPaa.value);
        if (certificadoPaa > 0 && (await this.leerCertificadosPaa())) {
            const fila = this.arrModal.find((otra) => otra.id === certificadoPaa);
            if (!fila || !(fila.available > 0)) {
                alerta(fila ? `El certificado ${fila.number} del plan de adquisiciones ya se solicitó completo.` : `El certificado del plan de adquisiciones no está vigente en ${this.strVigencia}.`);
                return;
            }
            this.elegirCertificadoPaa(fila);
        }
    },
    methods: {
        dmy,

        // ---------- Abrir una guardada ----------

        async getDatos() {
            const respuesta = await post("datos", { fiscal_year: this.strVigencia, number: this.strNumero });
            this.isCargado = respuesta.status === true;
            if (!respuesta.status) {
                this.strError = respuesta.msg ?? "No se pudo leer la solicitud.";
                return;
            }
            const s = respuesta.solicitud;
            this.objGuardada = s;
            this.strNumero = String(s.number);
            this.isEditable = respuesta.puede_editar_rubros;
            this.isParcial = respuesta.puede_guardar && !respuesta.puede_editar_rubros;
            this.strMotivoRubros = respuesta.motivo_rubros;
            this.strFechaMinima = respuesta.fecha_minima ?? "";
            this.strFechaMaxima = respuesta.fecha_maxima ?? "";
            this.objAnulacion = respuesta.anulacion;
            this.objSolicitud = {
                request_date: s.requestDate, area: s.areaCode, procurement_certificate: String(s.procurementCertificate?.id ?? ""), budget_type: s.budgetType, expense_type: s.expenseType,
                sector: s.sector, document_type: String(s.documentType), contract_type: Number(s.contractType) ? String(s.contractType) : "",
                act_number: s.actNumber, act_date: s.actDate, purpose: s.purpose,
            };
            this.strNombreSector = s.sectorName;
            this.arrLineas = s.lines.map(lineaDesdeServidor);
            this.objVigencias = vigenciasDesdeServidor(s.futureYears);
            this.arrCertificados = s.certificates;
            this.objCertificadoPaa = s.procurementCertificate;
            this.strGuardado = huella(this.formulario);
            this.abrirEnRevisar();
            if (this.isEditable) {
                this.leerTiposGasto();
            }
        },

        async ir(numero) {
            if (!Number.isInteger(numero) || numero < 1 || !(await confirmarDescartar(this.hayCambios))) {
                this.strNumero = String(this.objGuardada.number);
                return;
            }
            this.strNumero = String(numero);
            window.history.replaceState(null, "", urlBase + "ver/" + numero + "?vigencia=" + this.strVigencia);
            this.getDatos();
        },

        // ---------- Presupuesto ----------

        async leerTiposGasto() {
            this.arrTiposGasto = [];
            if (this.requiereTipoGasto) {
                const respuesta = await post("tipos-gasto", { budget_type: this.objSolicitud.budget_type });
                this.arrTiposGasto = respuesta.status ? respuesta.data : [];
            }
        },

        /** Los rubros son del tipo de presupuesto: al cambiarlo se quitan, con sus certificados. */
        async cambiarTipoPresupuesto(tipo) {
            if (this.arrLineas.length && !(await this.confirmar("¿Cambiar el tipo de presupuesto?", "Se quitan los rubros y los certificados agregados.", "Sí, cambiar"))) {
                this.intPresupuesto++;
                return;
            }
            Object.assign(this.objSolicitud, { budget_type: tipo, expense_type: "", sector: "" });
            this.strNombreSector = "";
            this.arrLineas = [];
            this.arrCertificados = [];
            this.leerTiposGasto();
        },

        /** El sector del encabezado es el del último rubro de inversión escogido. */
        elegirSector(sector, nombre) {
            this.objSolicitud.sector = sector;
            this.strNombreSector = nombre;
        },

        /** Para seguir en contra de lo recomendado hay que marcar que se acepta; el servidor lo deja en la auditoría. */
        async aceptar({ titulo, texto, casilla, falta }, boton) {
            const respuesta = await Swal.fire({
                title: titulo, text: texto, icon: "warning", input: "checkbox", inputPlaceholder: `${casilla} Quedará en la auditoría con mi usuario.`,
                inputValidator: (aceptado) => (aceptado ? undefined : falta),
                showCancelButton: true, confirmButtonText: boton, cancelButtonText: "Volver",
            });
            return respuesta.isConfirmed;
        },

        /** Lo que hay que aceptar para guardar, cada cosa en su ventana. */
        porAceptar() {
            return [
                this.strMenorValor && {
                    titulo: "¿Continuar por menor valor?",
                    texto: `${this.strMenorValor} Lo recomendado es modificar primero el plan en Almacén y pedir un certificado por el valor completo.`,
                    casilla: "Acepto continuar por menor valor.", falta: "Marque la casilla para continuar, o vuelva y modifique primero el plan.",
                },
                this.strSinCertificado && {
                    titulo: "¿Continuar sin certificado de proyecto?",
                    texto: `${this.strSinCertificado} Lo recomendado es solicitar primero el certificado a Planeación y agregarlo en el paso Soporte.`,
                    casilla: "Acepto continuar sin el certificado de proyecto.", falta: "Marque la casilla para continuar, o vuelva y solicite primero el certificado.",
                },
            ].filter(Boolean);
        },

        async aceptarTodo(decisiones) {
            for (const [i, decision] of decisiones.entries()) {
                if (!(await this.aceptar(decision, i === decisiones.length - 1 ? "Continuar y guardar" : "Continuar"))) {
                    return false;
                }
            }
            return true;
        },

        async confirmar(titulo, texto, boton) {
            const respuesta = await Swal.fire({ title: titulo, text: texto, icon: "warning", showCancelButton: true, confirmButtonText: boton, cancelButtonText: "Cancelar" });
            return respuesta.isConfirmed;
        },

        // ---------- Certificados de proyecto ----------

        lineasDe(certificado) {
            return this.arrLineas.filter((l) => l.certificate === certificado.id);
        },

        totalDe(certificado) {
            return sumaDe(this.lineasDe(certificado));
        },

        estaAgregado(certificado) {
            return this.arrCertificados.some((otro) => otro.id === certificado.id);
        },

        grupoDe(certificado) {
            if (!(certificado.available > 0)) {
                return "solicitado";
            }
            return certificado.similar.length ? "parecido" : "disponible";
        },

        textoParecidas(certificado) {
            const varias = certificado.similar.length > 1;
            return `parece ya solicitado: ${varias ? "las solicitudes" : "la solicitud"} ${certificado.similar.join(", ")} ${varias ? "piden" : "pide"} los mismos rubros por el mismo valor`;
        },

        abrirCertificados() {
            this.strBuscarModal = "";
            this.strFiltroModal = "disponible";
            this.arrMarcados = [];
            this.arrModal = [];
            this.strModal = "certificados";
            this.$nextTick(() => this.$refs.buscarModal?.focus());
            this.leerCertificados();
        },

        async leerCertificados() {
            this.isLoading = true;
            const respuesta = await post("certificados", { request_id: this.objGuardada?.id ?? "" });
            this.isLoading = false;
            if (!respuesta.status) {
                this.strModal = "";
                alerta(respuesta.msg, "error");
                return false;
            }
            this.arrModal = respuesta.data.map((fila) => ({
                ...fila,
                proyectos: [...new Map(fila.lines.map(({ line }) => [line.project, line.names.project])).entries()].map(([bpin, nombre]) => ({ bpin, nombre })),
                busqueda: normalizar([fila.number, fila.project_request, fila.purpose, fila.area_name, ...fila.lines.flatMap(({ line }) => [line.project, line.names.project, line.program, line.names.program, line.source, line.names.source])].join(" ")),
            }));
            return true;
        },

        /** Agrega el de la fila, con los que ya estén marcados, y cierra la ventana. */
        elegirCertificado(fila) {
            if (this.isLoading || this.estaAgregado(fila) || !(fila.available > 0)) {
                return;
            }
            this.agregarCertificados([...new Set([...this.arrMarcados, fila.id])]);
        },

        /** La casilla, para agregar varios a la vez. */
        marcarCertificado(fila) {
            if (this.estaAgregado(fila) || !(fila.available > 0)) {
                return;
            }
            this.arrMarcados = this.arrMarcados.includes(fila.id) ? this.arrMarcados.filter((id) => id !== fila.id) : [...this.arrMarcados, fila.id];
        },

        /** Trae los rubros de cada certificado, con lo que se puede pedir de cada uno, y propone lo que falte del encabezado. */
        async agregarCertificados(ids) {
            this.isLoading = true;
            const respuesta = await post("rubros-certificados", { ids: JSON.stringify(ids), request_id: this.objGuardada?.id ?? "" });
            this.isLoading = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.strModal = "";
            const completo = respuesta.data.find((certificado) => !(certificado.available > 0));
            if (completo) {
                alerta(`El certificado ${completo.number} ya se solicitó completo: no le queda valor por pedir.`);
                return;
            }
            if (this.objSolicitud.budget_type === "") {
                this.objSolicitud.budget_type = "2";
            }
            const sinSaldo = [];
            respuesta.data.forEach((certificado) => {
                const lineas = certificado.lines.map(({ line, available, balance }) => ({ linea: lineaDesdeServidor(line), valor: round2(Math.min(available, balance)), available }));
                sinSaldo.push(...lineas.filter(({ valor, available }) => valor < available).map(({ linea, valor, available }) =>
                    `${linea.project} / ${linea.program} - ${linea.source}: faltan $${formatNumber(available)} por solicitar y su saldo es $${formatNumber(Math.max(valor, 0))}`));
                const amarradas = this.amarrarSueltos(certificado, lineas);
                this.arrLineas.push(...lineas.filter(({ linea }) => !amarradas.has(claveRubro(linea))).filter(({ valor }) => valor > 0).map(({ linea, valor }) => ({ ...linea, value: valor })));
                this.arrCertificados.push({ ...certificado, similar: this.arrModal.find((fila) => fila.id === certificado.id)?.similar ?? [] });
                this.proponerDesde(certificado);
            });
            if (sinSaldo.length) {
                alerta("Presupuesto no tiene saldo para todo lo certificado. " + sinSaldo.join(". ") + ".");
            }
        },

        /**
         * Los rubros que ya estaban sin certificado y caben en este quedan
         * amarrados a él, con su cuenta y su valor, en vez de repetirse.
         */
        amarrarSueltos(certificado, lineas) {
            const amarradas = new Set();
            lineas.forEach(({ linea, available }) => {
                const clave = claveRubro(linea);
                const sueltas = this.arrLineas.filter((l) => !l.certificate && claveRubro(l) === clave);
                if (sueltas.length && sumaDe(sueltas) <= available) {
                    this.arrLineas = this.arrLineas.map((l) => (sueltas.includes(l) ? { ...l, certificate: certificado.id } : l));
                    amarradas.add(clave);
                }
            });
            return amarradas;
        },

        /** Lo que el usuario no haya llenado todavía. */
        proponerDesde(certificado) {
            const s = this.objSolicitud;
            if (s.area === "" && this.arrAreas.some((area) => String(area.code) === certificado.area)) {
                s.area = certificado.area;
            }
            if (s.purpose.trim() === "") {
                s.purpose = certificado.purpose;
            }
            if (s.sector === "") {
                s.sector = certificado.lines[0]?.line.program.slice(0, 2) ?? "";
            }
            if (!this.hayFuturas) {
                this.objVigencias = vigenciasDesdeServidor(certificado.future_years);
            }
        },

        async quitarCertificado(certificado) {
            if (this.lineasDe(certificado).length && !(await this.confirmar(`¿Quitar el certificado ${certificado.number}?`, "Se quitan también sus rubros.", "Sí, quitar"))) {
                return;
            }
            this.arrLineas = this.arrLineas.filter((l) => l.certificate !== certificado.id);
            this.arrCertificados = this.arrCertificados.filter((otro) => otro.id !== certificado.id);
        },

        urlCertificado(certificado) {
            return `${base_url}/planeacion/procesos/certificado-proyecto/ver/${certificado.number}/${certificado.year}`;
        },

        // ---------- Certificado del plan de adquisiciones ----------

        /** En una solicitud anterior a los certificados empieza por los de su código del plan. */
        abrirCertificadosPaa() {
            const codigo = this.strPaaSinCertificado && !this.objCertificadoPaa ? this.objGuardada.procurement.code : "";
            this.strBuscarModal = codigo;
            this.strFiltroModal = codigo ? "" : "disponible";
            this.arrModal = [];
            this.strModal = "paa";
            this.leerCertificadosPaa();
        },

        async leerCertificadosPaa() {
            this.isLoading = true;
            const respuesta = await post("certificados-paa", { request_id: this.objGuardada?.id ?? "" });
            this.isLoading = false;
            if (!respuesta.status) {
                this.strModal = "";
                alerta(respuesta.msg, "error");
                return false;
            }
            this.arrModal = respuesta.data.map((fila) => ({ ...fila, busqueda: normalizar([fila.number, fila.plan_code, fila.purpose, fila.method, fila.in_charge].join(" ")) }));
            return true;
        },

        elegirCertificadoPaa(fila) {
            if (!(fila.available > 0)) {
                return;
            }
            this.objCertificadoPaa = fila;
            this.objSolicitud.procurement_certificate = String(fila.id);
            if (this.objSolicitud.purpose.trim() === "") {
                this.objSolicitud.purpose = fila.purpose;
            }
            this.strModal = "";
        },

        textoParecidasPaa(certificado) {
            const varias = certificado.similar.length > 1;
            return `parece ya solicitado: ${varias ? "las solicitudes" : "la solicitud"} ${certificado.similar.join(", ")} ${varias ? "piden" : "pide"} el mismo valor del mismo código del plan`;
        },

        urlCertificadoPaa(certificado) {
            return `${base_url}/almacen/movimientos/certificado-paa/ver/${certificado.id}`;
        },

        // ---------- Guardar, anular e imprimir ----------

        /** Desde cualquier paso, primero lleva a lo que falta o a revisar. */
        async save() {
            if (this.isLoading || !(this.isEditable || this.isParcial)) {
                return;
            }
            if (this.isEditable && !this.isUltimoPaso) {
                this.irPaso(PASOS.length);
                return;
            }
            const incompleto = this.isEditable ? this.requisitos.find((requisito) => !requisito.listo) : undefined;
            if (incompleto) {
                this.mostrarPaso(incompleto.paso);
                this.isFaltaVisible = true;
                return;
            }
            if (!this.hayCambios) {
                alerta("No hay cambios para guardar.", "info");
                return;
            }
            const guardada = this.objGuardada;
            const faltante = this.isEditable ? this.faltantePaa : 0;
            const sinCertificado = this.isEditable && this.strSinCertificado !== "";
            const decisiones = this.isEditable ? this.porAceptar() : [];
            const confirmacion = decisiones.length ? { isConfirmed: await this.aceptarTodo(decisiones) } : await Swal.fire({
                title: guardada ? "¿Guardar los cambios?" : "¿Guardar la solicitud?",
                text: guardada ? `Se actualizará la solicitud ${guardada.number}.` : `Se guardará la solicitud de CDP por $${formatNumber(this.totalLineas)}.`,
                icon: "question", showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            const datos = { ...this.objSolicitud, requested_value: this.totalLineas, accepted_shortfall: faltante, accepted_uncertified: sinCertificado ? 1 : 0, future_years: JSON.stringify(this.objVigencias) };
            if (guardada) {
                datos.id = guardada.id;
            }
            if (this.isEditable) {
                datos.lines = JSON.stringify(this.arrLineas.map(lineaParaServidor));
            }
            this.isLoading = true;
            const respuesta = await post(guardada ? "actualizar" : "guardar", datos);
            this.isLoading = false;
            if (!respuesta.status) {
                await alerta(respuesta.msg, "error");
                // Otra solicitud pudo tomar valor del certificado: el aviso se calcula con lo que le queda ahora.
                if (this.isEditable && this.objCertificadoPaa && (await this.leerCertificadosPaa())) {
                    this.objCertificadoPaa = this.arrModal.find((fila) => fila.id === this.objCertificadoPaa.id) ?? this.objCertificadoPaa;
                }
                return;
            }
            await Swal.fire({ icon: "success", title: "Guardado", text: respuesta.msg, confirmButtonText: "Continuar" });
            if (guardada) {
                this.getDatos();
                return;
            }
            permitirSalida();
            window.location.href = urlBase + "ver/" + respuesta.consecutivo + "?vigencia=" + respuesta.vigencia;
        },

        /** Solo una pendiente y sin CDP; si no se puede, dice por qué. */
        async anular() {
            if (!this.objAnulacion) {
                return;
            }
            if (!this.objAnulacion.posible) {
                alerta(this.objAnulacion.motivo, "info");
                return;
            }
            if (!(await confirmarDescartar(this.hayCambios)) || !(await this.confirmar(`¿Anular la solicitud ${this.objGuardada.number}?`, "El saldo que reserva vuelve a quedar disponible, también en sus certificados.", "Sí, anular"))) {
                return;
            }
            const respuesta = await post("anular", { id: this.objGuardada.id });
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Anulada", text: respuesta.msg, confirmButtonText: "Continuar" });
            this.getDatos();
        },

        /** La solicitud guardada, con los campos que lee solicitudCdpPdf.php. */
        async pdf() {
            const s = this.objGuardada;
            if (!s) {
                return;
            }
            if (this.hayCambios) {
                const respuesta = await Swal.fire({
                    icon: "info", title: "Hay cambios sin guardar", text: "El PDF muestra los datos guardados. Guarde primero si quiere imprimir los cambios.",
                    showCancelButton: true, confirmButtonText: "Imprimir lo guardado", cancelButtonText: "Cancelar",
                });
                if (!respuesta.isConfirmed) {
                    return;
                }
            }
            const campos = {
                id: s.id, consecutivo: s.number, fechaSolicitud: s.requestDate, fechaVencimiento: s.expiryDate, tipoPresupuesto: s.budgetType,
                tipoGasto: s.expenseType, areaSolicitante: s.areaName, codArea: s.areaCode, codPaa: s.procurement.code, modalidad: s.procurement.method,
                objeto: s.purpose, codSector: s.sector, nombreSector: s.sectorName, tipoDocumento: s.documentType, tipoContrato: s.contractType,
                numeroActo: s.actNumber, fechaActo: s.actDate, estado: s.status,
            };
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = base_url + "/solicitudCdpPdf.php";
            Object.entries(campos).forEach(([nombre, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = nombre;
                input.value = valor ?? "";
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
});
App.config.globalProperties.$formatNumber = formatNumber;
App.use(Stylebook);
App.mount("#myapp");
