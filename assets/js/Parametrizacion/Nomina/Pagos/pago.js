/** Las variables de pago: sus datos y lo que hace falta para guardar. Reglas: docs/es/gestion-humana/variables-pago.md; las revisa VariablePago::fromInput(). */
import { server } from "../../../stylebook/index.js";
import { faltantes } from "../comun/guardar.js";

/** Sobre cuáles aportes cotiza. */
export const APORTES = { salud: "Salud", pension: "Pensión", arl: "ARL", parafiscales: "Parafiscales" };

/** "Paga salud", "Paga ARL". */
export const paga = (nombre) => `Paga ${nombre === APORTES.arl ? nombre : nombre.toLowerCase()}`;

export const CONCEPTOS = {
    funcionamiento: "Funcionamiento", temp_funcionamiento: "Temporal funcionamiento", inversion: "Inversión", temp_inversion: "Inversión temporal",
    comercio: "Gastos de comercialización", temp_comercio: "Temporal gastos de comercialización", servicios: "Viáticos",
};

const MARCAS = [...Object.keys(APORTES), "provisiona"];

const porCampo = (campos, valor) => Object.fromEntries(campos.map((campo) => [campo, valor(campo)]));

const conCampos = ({ nombre, provisiones }, marca, concepto) => ({ nombre, ...porCampo(MARCAS, marca), ...porCampo(Object.keys(CONCEPTOS), concepto), provisiones });

export const PAGO = {
    api: server("parametrizacion/nomina/pagos"),
    el: "la variable de pago", plural: "variables de pago", icono: "money", femenino: true,
    vacio: () => conCampos({ nombre: "", provisiones: [] }, () => false, () => ""),
    desdeServidor: (registro) => conCampos(registro, (campo) => registro[campo], (campo) => registro[campo]),
    paraServidor: (form) => conCampos({ ...form, provisiones: JSON.stringify(form.provisiones) }, (campo) => (form[campo] ? 1 : 0), (campo) => form[campo]),
    faltantesDe: (form) => faltantes([["nombre", "Escriba el nombre", form.nombre.trim() === ""]]),
};
