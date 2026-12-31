/**
 * Las columnas que muestra un formato y en cuál suma cada cuenta. Las reglas las revisan
 * ConfiguracionFormatoForm::fromInput() y ConfiguracionFormatoRecorder.
 */
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { apiDe, apiDeFormulario } from "../comun/api.js";

/** Para montarBuscar(). */
export const LISTA = {
    api: apiDe("configurar-formatos"), el: "el formato", icono: "settings", clave: "code", conRevision: true, conEstado: false,
    nota: "Qué columnas muestra cada formato y qué cuentas suma cada una. Los que tienen error no generan bien el informe.",
};

/** Una cuenta va una vez en cada concepto. */
export const claveDe = ({ concept, account }) => `${concept}|${account}`;

/** Las cuentas con su columna; 0 es ninguna. */
export const columnasDe = (cuentas) => Object.fromEntries(cuentas.map((cuenta) => [claveDe(cuenta), cuenta.column]));

/**
 * Para montarCrear() y montarVer(). `limites` lleva solo las columnas visibles, cada una con su valor
 * límite: {id: valor}; `columnas`, la de cada cuenta: {"concepto|cuenta": id}.
 */
export const FORMATO = {
    ...LISTA,
    api: apiDeFormulario(LISTA.api, {
        clave: "formato",
        registroDe: ({ nombre, columnas, cuentas, anomalias }) => ({ nombre, columnas, cuentas, anomalias }),
    }),
    vacio: () => ({ formato: "", limites: {}, columnas: {} }),
    desdeServidor: ({ columnas, cuentas }) => ({
        limites: Object.fromEntries(columnas.filter(({ visible }) => visible).map(({ id, limit }) => [id, limit])),
        columnas: columnasDe(cuentas),
    }),
    paraServidor: ({ formato, limites, columnas }) => ({
        formato,
        columnas: JSON.stringify(Object.entries(limites).map(([id, valor]) => ({ id: Number(id), valor: valor ?? 0 }))),
        cuentas: JSON.stringify(Object.entries(columnas).map(([clave, columna]) => {
            const corte = clave.lastIndexOf("|");
            return { concepto: clave.slice(0, corte), cuenta: clave.slice(corte + 1), columna };
        })),
    }),
    faltantesDe: ({ columnas }) => faltantes([
        ["columnas", "Al menos una columna calculada debe tener una cuenta.", !Object.values(columnas).some((columna) => columna > 0)],
    ]),
};
