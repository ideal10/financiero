/**
 * The form of a request: what the user fills in, what comes of it and how it
 * is read from the server and sent back. It asks nothing and shows nothing.
 */
import { round2, sumOf, toDateInput } from "../../../../stylebook/index.js";
import { CONTRATO, INVERSION, api, conTipoGasto, vencimiento } from "../solicitud.js";
import { claveRubro, esDeInversion, lineaDesdeServidor, lineaParaServidor } from "./linea.js";

const { computed, reactive, ref, watch } = Vue;

const datosVacios = () => ({
    request_date: toDateInput(new Date()), area: "", procurement_certificate: "", budget_type: "", expense_type: "", sector: "", document_type: CONTRATO,
    contract_type: "", act_number: "", act_date: "", purpose: "",
});
const futurasDesdeServidor = (futuras) => ({
    agreement_number: futuras.agreementNumber,
    agreement_purpose: futuras.agreementPurpose,
    lines: futuras.lines.map((linea) => ({ ...linea, value: Number(linea.value) })),
});

export function useFormulario() {
    const datos = ref(datosVacios());
    const lineas = ref([]);
    const futuras = ref({ agreement_number: "", agreement_purpose: "", lines: [] });
    /** The project certificates added (CertificadoParaSolicitud::toArray()). */
    const certificados = ref([]);
    /** The one of the procurement plan (CertificadoPaaParaSolicitud::toArray()). */
    const paa = ref(null);
    /** The saved request (SolicitudCdpQuery::find()); null while creating. */
    const guardada = ref(null);
    /** The days the server admits for the request, Y-m-d or empty. */
    const fechas = ref({ minima: "", maxima: "" });
    const nombreSector = ref("");
    const catalogos = ref({ areas: [], detalles_sectoriales: [], sectoriales_gasto: [], politicas_publicas: [], entidad: {} });
    const tiposGasto = ref([]);

    const esContrato = computed(() => datos.value.document_type === CONTRATO);
    const total = computed(() => sumOf(lineas.value));
    /** The investment lines of the current year, which in a contract should come from a project certificate (RequisitosContrato). */
    const lineasPorCertificar = computed(() => lineas.value.filter((linea) => esDeInversion(linea) && String(linea.expense_validity) === "1"));
    /** The active ones and the one the request already has, even if it no longer is. */
    const areas = computed(() => {
        const lista = catalogos.value.areas.map(({ code, name }) => ({ value: String(code), label: name }));
        const { areaCode, areaName } = guardada.value ?? {};
        return !areaCode || lista.some(({ value }) => value === areaCode) ? lista : [...lista, { value: areaCode, label: areaName }];
    });

    watch(() => datos.value.budget_type, async (tipo) => {
        tiposGasto.value = [];
        const respuesta = conTipoGasto(tipo) ? await api.post("tipos-gasto", { budget_type: tipo }) : null;
        if (respuesta?.status && tipo === datos.value.budget_type) {
            tiposGasto.value = respuesta.data;
        }
    });

    function ponerPaa(certificado) {
        paa.value = certificado;
        datos.value.procurement_certificate = String(certificado?.id ?? "");
    }

    /** What the user has not filled in yet, from a project certificate. */
    function proponerDesde(certificado) {
        const actual = datos.value;
        if (actual.area === "" && areas.value.some(({ value }) => value === certificado.area)) {
            actual.area = certificado.area;
        }
        actual.purpose = actual.purpose.trim() === "" ? certificado.purpose : actual.purpose;
        actual.sector ||= certificado.lines[0]?.line.program.slice(0, 2) ?? "";
        if (!formulario.hayFuturas) {
            futuras.value = futurasDesdeServidor(certificado.future_years);
        }
    }

    const lineasSinCertificado = computed(() => lineasPorCertificar.value.filter((linea) => !linea.certificate));

    const formulario = reactive({
        datos, lineas, futuras, certificados, paa, guardada, fechas, catalogos, tiposGasto, esContrato, total, lineasPorCertificar, areas,
        lineasSinCertificado,
        /** A contract can go on without the project certificate if that is accepted; an administrative act is not asked. */
        faltaCertificar: computed(() => esContrato.value && lineasSinCertificado.value.length > 0),
        totalFuturas: computed(() => sumOf(futuras.value.lines)),
        hayFuturas: computed(() => futuras.value.lines.length > 0 || `${futuras.value.agreement_number}${futuras.value.agreement_purpose}`.trim() !== ""),
        /** The saved one while the date does not change; if it does, the one it would have. */
        vence: computed(() => (guardada.value?.requestDate === datos.value.request_date ? guardada.value.expiryDate : vencimiento(datos.value.request_date))),
        /** What the certificate of the plan lacks to cover the request; it can go on if that is accepted. */
        faltantePaa: computed(() => (esContrato.value && paa.value ? Math.max(0, round2(total.value - paa.value.available)) : 0)),
        /** The code of the plan of a request older than the certificates, which only kept that. */
        codigoPaaAnterior: computed(() => {
            const plan = guardada.value?.procurement;
            return plan?.id && !guardada.value.procurementCertificate ? `${plan.code} - ${plan.description}` : "";
        }),
        /** The fiscal year of the user, which is the one of the certificates that can be chosen. */
        vigencia: computed(() => catalogos.value.vigencia ?? guardada.value?.fiscalYear ?? ""),
        nombreArea: computed(() => areas.value.find(({ value }) => value === String(datos.value.area))?.label ?? ""),
        nombreGasto: computed(() => {
            const codigo = datos.value.expense_type;
            const nombre = tiposGasto.value.find(({ code }) => code === codigo)?.name ?? (guardada.value?.expenseType === codigo ? guardada.value.expenseTypeName : "");
            return codigo ? `${codigo} - ${nombre}` : "";
        }),
        sector: computed(() => [datos.value.sector, nombreSector.value].filter(Boolean).join(" - ")),

        certificadoDe: (linea) => certificados.value.find(({ id }) => id === linea.certificate),
        lineasDe: (certificado) => lineas.value.filter((linea) => linea.certificate === certificado.id),
        totalDe: (certificado) => sumOf(lineas.value.filter((linea) => linea.certificate === certificado.id)),

        /** The lines are of the budget type: with another one they go, and their certificates too. */
        cambiarPresupuesto(tipo) {
            Object.assign(datos.value, { budget_type: tipo, expense_type: "", sector: "" });
            nombreSector.value = "";
            lineas.value = [];
            certificados.value = [];
        },
        ponerSector(codigo, nombre) {
            datos.value.sector = codigo;
            nombreSector.value = nombre;
        },
        ponerPaa,
        elegirPaa(certificado) {
            ponerPaa(certificado);
            datos.value.purpose = datos.value.purpose.trim() === "" ? certificado.purpose : datos.value.purpose;
        },

        /**
         * Adds a certificate with what can be asked of each of its lines. The
         * lines already here without one that fit in it are tied to it, with
         * their account and their value, instead of being repeated.
         *
         * @returns {{linea: object, valor: number, porSolicitar: number}[]} the ones Presupuesto has no balance for
         */
        agregarCertificado(certificado) {
            if (certificados.value.some(({ id }) => id === certificado.id)) {
                return [];
            }
            datos.value.budget_type ||= INVERSION;
            const rubros = certificado.lines.map(({ line, available, balance }) => ({ linea: lineaDesdeServidor(line), valor: round2(Math.min(available, balance)), porSolicitar: available }));
            const nuevos = rubros.filter(({ linea, valor, porSolicitar }) => {
                const sueltas = lineas.value.filter((otra) => !otra.certificate && claveRubro(otra) === claveRubro(linea));
                const seAmarran = sueltas.length > 0 && sumOf(sueltas) <= porSolicitar;
                if (seAmarran) {
                    lineas.value = lineas.value.map((otra) => (sueltas.includes(otra) ? { ...otra, certificate: certificado.id } : otra));
                }
                return !seAmarran && valor > 0;
            });
            lineas.value = [...lineas.value, ...nuevos.map(({ linea, valor }) => ({ ...linea, value: valor }))];
            certificados.value = [...certificados.value, certificado];
            proponerDesde(certificado);
            return rubros.filter(({ valor, porSolicitar }) => valor < porSolicitar);
        },
        quitarCertificado(certificado) {
            lineas.value = lineas.value.filter((linea) => linea.certificate !== certificado.id);
            certificados.value = certificados.value.filter(({ id }) => id !== certificado.id);
        },

        /** Fills the form with a saved request. */
        abrir(solicitud) {
            guardada.value = solicitud;
            datos.value = {
                request_date: solicitud.requestDate, area: solicitud.areaCode, procurement_certificate: "", budget_type: solicitud.budgetType, expense_type: solicitud.expenseType,
                sector: solicitud.sector, document_type: String(solicitud.documentType), contract_type: Number(solicitud.contractType) ? String(solicitud.contractType) : "",
                act_number: solicitud.actNumber, act_date: solicitud.actDate, purpose: solicitud.purpose,
            };
            ponerPaa(solicitud.procurementCertificate);
            nombreSector.value = solicitud.sectorName;
            lineas.value = solicitud.lines.map(lineaDesdeServidor);
            futuras.value = futurasDesdeServidor(solicitud.futureYears);
            certificados.value = solicitud.certificates;
        },
        /** What the user can change, to know if it did. */
        contenido: () => [datos.value, lineas.value, futuras.value],
        /** The fields NuevaSolicitudCdp and EdicionSolicitudCdp read; the lines go only if they can change. */
        paraServidor: (conLineas) => ({
            ...datos.value,
            requested_value: total.value,
            accepted_shortfall: conLineas ? formulario.faltantePaa : 0,
            accepted_uncertified: conLineas && formulario.faltaCertificar ? 1 : 0,
            future_years: JSON.stringify(futuras.value),
            ...(guardada.value ? { id: guardada.value.id } : {}),
            ...(conLineas ? { lines: JSON.stringify(lineas.value.map(lineaParaServidor)) } : {}),
        }),
    });

    return formulario;
}
