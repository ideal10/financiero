/** A filed purchase destination: how the server writes it, what it lacks and what it sends back. */
import { page, round2, server } from "../../../stylebook/index.js";

/** The endpoints of the screens. */
export const api = server("Contabilidad/Procesos/RadicarDestino");

/** The pages. */
export const urlDe = (pagina) => `${page.url}/contabilidad/procesos/radicar-destino/${pagina}`;

/** DestinoCompraSearch::STATUS_NAMES; any other status is a reversed one. */
export const ESTADOS = { S: { label: "Activo", tone: "success" }, N: { label: "Anulado", tone: "danger" } };
export const estadoDe = (codigo) => ESTADOS[codigo] ?? { label: "Reversado", tone: "neutral" };

/** How many pairs of accounts a budget line can have. */
export const MAXIMO_CUENTAS = 3;

/** The tabs, in the order they are filled in. */
export const DESTINO = "destino";
export const CUENTAS = "cuentas";
export const RETENCIONES = "retenciones";

export const sinCuenta = () => ({ debito: null, credito: "" });

/** The part of the RP's value a withholding takes, in whole pesos. */
export const valorRetenido = (valorRp, porcentaje) => Math.round(valorRp * (porcentaje / 100));

/** What the user fills in, over the lines of an RP. */
export const formularioVacio = () => ({ valorRp: 0, rubros: [], retenciones: [], noAplica: false });

/** DestinoCompraScreen::budgetLine(); its id is the one of the RP line on Crear and of the filed line on Ver. */
export const rubroDesdeServidor = (item) => ({
    ...item,
    id: String(item.id ?? item.id_cdpdetalle),
    valor: Number(item.valor),
    destino: item.destino_compra ?? "",
    isContabiliza: item.contabiliza !== "N",
    cuentas: item.cuentas_contables?.length
        ? item.cuentas_contables.map(({ cuenta_debito: debito, cuenta_credito: credito }) => ({ debito: debito ? { code: debito, name: "" } : null, credito: credito ?? "" }))
        : [sinCuenta()],
});

/** A withholding of the catalog, applied to the RP. */
export const retencionAplicada = ({ id, codigo, nombre, retencion }, valorRp) => ({ id: String(id), codigo, nombre, porcentaje: Number(retencion) || 0, valor: valorRetenido(valorRp, Number(retencion) || 0) });

export const retencionDesdeServidor = ({ id_retencion: id, codigo, nombre, porcentaje, valor }) => ({ id: String(id), codigo, nombre, porcentaje: Number(porcentaje) || 0, valor: Number(valor) || 0 });

/** As save and update read it (DestinoCompraScreen::settings() and withholdings()). */
export const paraServidor = ({ rubros, retenciones, noAplica }) => ({
    detalle: JSON.stringify(rubros.map(({ id, destino, isContabiliza, cuentas }) => ({
        id, destino_compra: destino, contabiliza: isContabiliza ? "S" : "N",
        cuentas_contables: cuentas.map(({ debito, credito }) => ({ cuenta_debito: debito?.code ?? "", cuenta_credito: credito })),
    }))),
    retenciones: JSON.stringify(retenciones.map(({ id, codigo, porcentaje, valor }) => ({ id, codigo, porcentaje, valor }))),
    no_aplica_retenciones: noAplica ? "1" : "0",
});

export const totalDe = (filas) => round2(filas.reduce((suma, { valor }) => suma + valor, 0));

const tieneCuentas = ({ cuentas }) => cuentas.every(({ debito, credito }) => debito !== null && credito !== "");

/** Whether a budget line has what its tab asks for. */
export const isRubroListo = { [DESTINO]: ({ destino }) => destino !== "", [CUENTAS]: tieneCuentas };

/** Whether any of the accounts was chosen, which changing the destination loses. */
export const tieneAlgunaCuenta = ({ cuentas }) => cuentas.some(({ debito }) => debito !== null);

/** The accounts depend on the destination: with another one they are chosen again. */
export function ponerDestino(rubro, destino) {
    if (rubro.destino !== destino) {
        rubro.destino = destino;
        rubro.cuentas = [sinCuenta()];
    }
}

/** The first thing missing to save, with the tab it is in; null if nothing is. */
export function faltaDe({ rubros, retenciones, noAplica }) {
    if (!rubros.every(isRubroListo[DESTINO])) {
        return { pestana: DESTINO, mensaje: "Debe seleccionar el destino de compra en todos los rubros." };
    }
    if (!rubros.every(isRubroListo[CUENTAS])) {
        return { pestana: CUENTAS, mensaje: "Debe seleccionar la cuenta débito y crédito en todos los rubros de la programación contable." };
    }
    return noAplica || retenciones.length ? null : { pestana: RETENCIONES, mensaje: "Debe agregar al menos una retención o marcar que no aplican retenciones." };
}

/** The data of the RP to read; the slot `contrato` draws its links. */
export const datosDelRp = (rp) => [
    { label: "Fecha del RP", value: rp.fecha, format: "date" },
    { label: "CDP", value: rp.idcdp },
    { label: "Contrato", value: rp.contrato, key: "contrato" },
    { label: "Valor", value: Number(rp.valor), format: "money", accent: true },
    { label: "Tercero", value: [rp.tercero, rp.nombre_tercero].filter(Boolean).join(" - "), wide: true },
    { label: "Objeto", value: rp.objeto, wide: true },
];
