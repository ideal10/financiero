/** A budget line of the request, with the field names LineaSolicitud::fromInput() reads; its value is null while empty. */
import { round2, sumOf } from "../../../../stylebook/index.js";

/** A line of SolicitudCdpQuery::find() or of a certificate, as the form keeps it. */
export const lineaDesdeServidor = (linea) => ({
    budget_section: linea.budgetSection, payment_method: linea.paymentMethod, expense_validity: linea.expenseValidity,
    account: linea.account, source: linea.source, cpc: linea.cpc, value: Number(linea.value), program: linea.program,
    project: linea.project, project_id: Number(linea.projectId), goal: linea.goal, sectoral_detail: linea.sectoralDetail,
    sectoral_expense: linea.sectoralExpense, public_policy: linea.publicPolicy, certificate: Number(linea.certificate ?? 0), names: { ...linea.names },
});

/** The fields the server reads, without the names. */
export const lineaParaServidor = ({ names, ...linea }) => ({ ...linea, value: linea.value ?? 0 });

/** A new line from a budget line of the search (BusquedaRubroSolicitud), with the default classifiers. */
export const lineaDesdeRubro = (rubro) => ({
    budget_section: rubro.budget_section, payment_method: rubro.payment_method, expense_validity: rubro.expense_validity,
    account: rubro.account, source: rubro.source, cpc: "", value: null, program: rubro.program,
    project: rubro.project, project_id: rubro.project_id, goal: rubro.goal, sectoral_detail: "0",
    sectoral_expense: "0", public_policy: "1", certificate: 0,
    names: {
        budgetSection: rubro.nombre_dependencia, expenseValidity: rubro.nombre_vigencia, source: rubro.nombre_fuente, cpc: "",
        account: rubro.program ? "" : rubro.nombre, project: rubro.program ? rubro.nombre : "", program: rubro.nombre_indicador,
    },
});

export const esDeInversion = (linea) => linea.program !== "";

/** The account and the CPC do not come in a project certificate: they are chosen here. */
export const estaIncompleta = (linea) => linea.account === "";

/** The budget line a line takes its balance from, as LineaSolicitud::budgetKey(). */
export const claveRubro = (l) => [l.budget_section, l.payment_method, l.expense_validity, esDeInversion(l) ? "" : l.account, l.source, l.program, l.project, l.goal].join("|");

/** The whole code of the budget line without its goal: as the server looks for one of expenses, and for the messages. */
export const codigoDeRubro = (l) => [...(esDeInversion(l) ? [l.program, l.project] : [l.account]), l.source, l.budget_section, l.expense_validity, l.payment_method].join("-");

/** The same line, as LineaSolicitud::sameAs(): every code but the value. */
export const mismaLinea = (a, b) => ["budget_section", "payment_method", "expense_validity", "account", "source", "cpc", "program", "project", "goal", "sectoral_detail", "sectoral_expense", "public_policy"]
    .every((campo) => String(a[campo]) === String(b[campo]));

/** What is left to ask from the certificate of the line, without the others; no certificate, no limit. */
export function restanteDelCertificado(linea, otras, certificados) {
    if (!linea.certificate) {
        return Infinity;
    }
    const clave = claveRubro(linea);
    const rubro = certificados.find(({ id }) => id === linea.certificate)?.lines.find(({ line }) => claveRubro(lineaDesdeServidor(line)) === clave);
    return round2(Number(rubro?.available ?? 0) - sumOf(otras.filter((otra) => otra.certificate === linea.certificate && claveRubro(otra) === clave)));
}

/** The balance of the server less the other lines of the form on the same budget line, within what the certificate has left. */
export function disponibleDe(linea, saldo, otras, certificados) {
    const clave = claveRubro(linea);
    return Math.min(round2(Number(saldo) - sumOf(otras.filter((otra) => claveRubro(otra) === clave))), restanteDelCertificado(linea, otras, certificados));
}
