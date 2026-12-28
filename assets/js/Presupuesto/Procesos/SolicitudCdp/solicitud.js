/** What every CDP request screen knows: its endpoints, its names and its dates. */
import { page, server, toDateInput } from "../../../stylebook/index.js";

export const api = server("presupuesto/procesos/solicitud-cdp");

const TONOS = { S: "warning", A: "success", N: "danger" };

/** Each status says which step follows. The names are the ones of the server (SolicitudCdpSearch). */
export const ESTADOS = Object.fromEntries(Object.entries(page.screen.estados).map(([codigo, label]) => [codigo, { label, tone: TONOS[codigo] }]));

export const TIPOS_PRESUPUESTO = Object.entries(page.screen.tiposPresupuesto).map(([value, label]) => ({ value, label }));

export const FUNCIONAMIENTO = "1";
export const INVERSION = "2";
export const MIXTO = "3";

export const CONTRATO = "1";
export const ACTO = "2";

export const TIPOS_CONTRATO = [
    { value: "1", label: "Obra" },
    { value: "2", label: "Consultoría servicio" },
    { value: "3", label: "Suministro y/o compraventa" },
    { value: "4", label: "Prestación de servicios" },
    { value: "5", label: "Otro" },
];

/** The label of a value in one of those lists, or "". */
export const nombreDe = (lista, valor) => lista.find((opcion) => opcion.value === String(valor))?.label ?? "";

/** The options of a list of {code, name}, with the code in sight. */
export const conCodigo = (lista) => lista.map(({ code, name }) => ({ value: code, label: `${code} - ${name}` }));

/** Budget types that need an expense type (operating, debt, operation expenses). */
export const conTipoGasto = (tipo) => [FUNCIONAMIENTO, "4", "5"].includes(String(tipo));

/** Only the investment lines come from a project certificate. */
export const admiteCertificados = (tipo) => ["", INVERSION, MIXTO].includes(tipo);

/**
 * The expiry of a request dated on that Y-m-d day, as
 * NuevaSolicitudCdp::expiryFor(): 120 days later, but never past December 31
 * of its year (the budget is annual).
 */
export function vencimiento(fecha) {
    if (!fecha) {
        return "";
    }
    const [anio, mes, dia] = fecha.split("-").map(Number);
    return toDateInput(new Date(Math.min(new Date(anio, mes - 1, dia + 120), new Date(anio, 11, 31))));
}

export const urlDeCertificadoProyecto = (certificado) => server("planeacion/procesos/certificado-proyecto").urlOf(`ver/${certificado.number}/${certificado.year}`);
export const urlDeCertificadoPaa = (certificado) => server("almacen/movimientos/certificado-paa").urlOf(`ver/${certificado.id}`);
export const urlDeCdp = (cdp, vigencia) => server("presupuesto/procesos/cdp").urlOf(`ver/${cdp}?vigencia=${vigencia}`);
/** Where a certificate of the plan is asked for, or the plan is changed. */
export const urlDeSolicitudPaa = server("almacen/movimientos/solicitud-paa").urlOf("crear");
/** Where a project certificate is asked for. */
export const urlDeSolicitudProyecto = server("planeacion/procesos/solicitud-proyecto").urlOf("crear");
