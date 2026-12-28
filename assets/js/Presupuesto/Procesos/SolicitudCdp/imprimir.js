/** The PDF of a request, which solicitudCdpPdf.php makes with what is saved and not with what is on screen. */
import { openDocument, page } from "../../../stylebook/index.js";

/** @param {object} s  the saved request (SolicitudCdpQuery::find()) */
export const imprimir = (s) => openDocument(`${page.url}/solicitudCdpPdf.php`, {
    id: s.id, consecutivo: s.number, fechaSolicitud: s.requestDate, fechaVencimiento: s.expiryDate, tipoPresupuesto: s.budgetType,
    tipoGasto: s.expenseType, areaSolicitante: s.areaName, codArea: s.areaCode, codPaa: s.procurement.code, modalidad: s.procurement.method,
    objeto: s.purpose, codSector: s.sector, nombreSector: s.sectorName, tipoDocumento: s.documentType, tipoContrato: s.contractType,
    numeroActo: s.actNumber, fechaActo: s.actDate, estado: s.status,
});
