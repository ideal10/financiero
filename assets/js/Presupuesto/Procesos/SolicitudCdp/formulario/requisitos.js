/**
 * What a request needs, read from its form (useFormulario()). The server
 * checks it all again on saving (NuevaSolicitudCdp, RequisitosContrato).
 */
import { formatDate, formatMoney } from "../../../../stylebook/index.js";
import { conTipoGasto } from "../solicitud.js";
import { avisoPaa, avisoProyecto } from "./certificados.js";
import { esDeInversion, estaIncompleta } from "./linea.js";
import { RUBROS, SOLICITANTE, SOPORTE } from "./pasos.js";

/** What is missing to save, with the step where it is fixed. */
export function paraGuardar(formulario) {
    const { datos, lineas, paa, esContrato } = formulario;
    const certificado = formulario.certificados.find((otro) => formulario.lineasDe(otro).length > 0 && datos.request_date < otro.date);
    const requisito = (step, name, isReady) => ({ step, name, isReady });
    const lista = [
        requisito(SOPORTE, "fecha", datos.request_date !== ""),
        requisito(SOPORTE, "tipo de presupuesto", datos.budget_type !== ""),
        requisito(SOPORTE, "tipo de gasto", !conTipoGasto(datos.budget_type) || datos.expense_type !== ""),
        requisito(RUBROS, "al menos un rubro", lineas.length > 0),
        requisito(RUBROS, "completar la cuenta CCPET de cada rubro", !lineas.some(estaIncompleta)),
        requisito(RUBROS, "valor en cada rubro", lineas.every((linea) => linea.value > 0)),
        requisito(SOLICITANTE, "área solicitante", datos.area !== ""),
        requisito(SOLICITANTE, "objeto", datos.purpose.trim() !== ""),
    ];
    if (certificado) {
        lista.push(requisito(SOPORTE, `una fecha desde el ${formatDate(certificado.date)}, la del certificado de proyecto ${certificado.number}`, false));
    }
    if (!esContrato) {
        return [...lista, requisito(SOPORTE, "número y fecha del acto", String(datos.act_number).trim() !== "" && datos.act_date !== "")];
    }
    return [
        requisito(SOPORTE, "certificado PAA", paa !== null),
        requisito(SOPORTE, "tipo de contrato", Number(datos.contract_type) > 0),
        ...(paa ? [requisito(SOPORTE, `una fecha desde el ${formatDate(paa.date)}, la del certificado PAA ${paa.number}`, datos.request_date >= paa.date)] : []),
        ...lista,
        requisito(RUBROS, "agregar los rubros de inversión desde su certificado de proyecto", formulario.lineasSinCertificado.length === 0),
    ];
}

/** What a contract needs to start: the two certificates and the CDP of this request. */
export function paraContratar(formulario) {
    const { paa, guardada, faltantePaa, codigoPaaAnterior } = formulario;
    const sinProyecto = formulario.lineasSinCertificado.length;
    const conProyecto = formulario.certificados.filter((certificado) => formulario.lineasDe(certificado).length).map(({ number }) => number).join(", ");
    const delPlan = codigoPaaAnterior ? `Sin certificado amarrado. Código del plan: ${codigoPaaAnterior}` : "Falta el certificado PAA";
    const deProyecto = sinProyecto ? `${sinProyecto === 1 ? "Un rubro no sale" : `${sinProyecto} rubros no salen`} de un certificado de proyecto` : `Certificado ${conProyecto}`;
    return [
        {
            label: "Está en el plan anual de adquisiciones", isReady: paa !== null,
            value: paa ? `Certificado PAA ${paa.number} del ${formatDate(paa.date)}${faltantePaa > 0 ? `. Por menor valor: faltan ${formatMoney(faltantePaa)}` : ""}` : delPlan,
        },
        {
            label: "Está en el banco de proyectos", isReady: sinProyecto === 0,
            value: formulario.lineasPorCertificar.length ? deProyecto : "No aplica: no es de inversión",
        },
        {
            label: "Tiene disponibilidad presupuestal", isReady: Boolean(guardada?.cdp),
            value: guardada?.cdp ? `CDP ${guardada.cdp} de ${guardada.fiscalYear}` : "Falta que Presupuesto expida el CDP de esta solicitud",
        },
    ];
}

/** What is good to know before saving, but does not prevent it. */
export function avisos(formulario) {
    const { paa, esContrato } = formulario;
    const sueltos = esContrato ? 0 : formulario.lineas.filter((linea) => esDeInversion(linea) && !linea.certificate).length;
    return [
        esContrato && avisoPaa(paa),
        sueltos && `${sueltos === 1 ? "Un rubro de inversión no sale" : `${sueltos} rubros de inversión no salen`} de un certificado de proyecto. La solicitud se puede guardar, pero no quedará amarrada a él.`,
        ...formulario.certificados.map(avisoProyecto),
    ].filter(Boolean);
}
