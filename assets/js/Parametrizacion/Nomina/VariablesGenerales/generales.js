/**
 * Los datos de Variables generales: sus campos, lo que hace falta para guardar y cómo se guardan.
 * Reglas: docs/es/gestion-humana/variables-generales.md; las revisa otra vez
 * VariablesGenerales::fromInput().
 */
import { server } from "../../../stylebook/index.js";
import { faltantes } from "../comun/guardar.js";

export const api = server("parametrizacion/nomina/generales");

/** Cada campo con el concepto de su norma, si no se llama igual. Los tres de la bonificación salen de una: va en el primero. */
export const GRUPOS = [
    { titulo: "Valores del año", campos: [
        { campo: "uvt", nombre: "UVT", requerido: true },
        { campo: "salario", nombre: "Salario mínimo", requerido: true },
        { campo: "base_fondo", nombre: "Base del fondo de solidaridad" },
        { campo: "horas_mensuales", nombre: "Horas mensuales", tipo: "entero", requerido: true },
    ] },
    { titulo: "Auxilios", campos: [
        { campo: "transporte", nombre: "Auxilio de transporte" },
        { campo: "base_transporte", nombre: "Tope para auxilio de transporte" },
        { campo: "alimentacion", nombre: "Subsidio de alimentación" },
        { campo: "base_alimentacion", nombre: "Tope para subsidio de alimentación" },
    ] },
    { titulo: "Bonificación por servicios", campos: [
        { campo: "tope_bonificacion", nombre: "Tope mensual", norma: "bonificacion_servicios", ancho: true },
        { campo: "bonificacion_menor", nombre: "Porcentaje hasta el tope", tipo: "porcentaje", norma: null },
        { campo: "bonificacion_mayor", nombre: "Porcentaje si pasa del tope", tipo: "porcentaje", norma: null },
    ] },
    { titulo: "Vacaciones", campos: [
        { campo: "dias_recreacion", nombre: "Días de bonificación de recreación", tipo: "entero", norma: "bonificacion_recreacion" },
    ] },
].map((grupo) => ({ ...grupo, campos: grupo.campos.map((dato) => ({ tipo: "pesos", requerido: false, norma: dato.campo, ...dato })) }));

const VALORES = GRUPOS.flatMap(({ campos }) => campos);

export const TERCEROS = { arl: "ARL", ccf: "Caja de compensación", icbf: "ICBF", sena: "SENA", esap: "ESAP", inst: "Institutos técnicos" };

const porCampo = (campos, valor) => Object.fromEntries(campos.map((campo) => [campo, valor(campo)]));

export const formularioVacio = () => ({
    vigencia: String(new Date().getFullYear() + 1),
    ...porCampo(VALORES.map(({ campo }) => campo), () => null),
    ...porCampo(Object.keys(TERCEROS), () => null),
});

export const formularioDesdeServidor = (registro) => ({
    vigencia: String(registro.vigencia),
    ...porCampo(VALORES.map(({ campo }) => campo), (campo) => registro[campo]),
    ...porCampo(Object.keys(TERCEROS), (campo) => (registro[campo].code ? registro[campo] : null)),
});

const paraServidor = (form) => ({ ...form, ...porCampo(Object.keys(TERCEROS), (campo) => form[campo]?.code) });

const faltantesDe = (form) => faltantes([
    ["vigencia", "Escriba la vigencia con cuatro cifras", !/^20\d{2}$/.test(form.vigencia)],
    ...VALORES.filter(({ requerido }) => requerido).map(({ campo }) => [campo, "Debe ser mayor que cero", !(Number(form[campo]) > 0)]),
    ...Object.keys(TERCEROS).map((campo) => [campo, "Escoja el tercero", !form[campo]]),
]);

export const GENERALES = { api, icono: "calendar", vacio: formularioVacio, paraServidor, faltantesDe };
