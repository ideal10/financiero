/** Las cuentas contables con las que se reporta un concepto. Las reglas las revisa ConfiguracionConceptoForm::fromInput(). */
import { nuevaFila } from "../../../../Parametrizacion/Nomina/comun/filas.js";
import { faltantes } from "../../../../Parametrizacion/Nomina/comun/guardar.js";
import { apiDe, apiDeFormulario } from "../comun/api.js";

/** Para montarBuscar(). */
export const LISTA = {
    api: apiDe("configurar-conceptos"), el: "el concepto", icono: "calculator",
    nota: "Las cuentas contables con las que se reporta cada concepto. Al cambiarlas, revise y guarde también el formato.",
};

/** Para montarCrear() y montarVer(). `tipo` es el valor que toma la cuenta; vacío si no se ha escogido. */
export const CONCEPTO = {
    ...LISTA,
    api: apiDeFormulario(LISTA.api),
    vacio: () => ({ formato: "", codigo: "", cuentas: [] }),
    desdeServidor: ({ format, concept, accounts }) => ({
        formato: format, codigo: concept,
        cuentas: accounts.map(({ account, name, type }) => nuevaFila({ cuenta: account, nombre: name, tipo: type || "" })),
    }),
    paraServidor: ({ formato, codigo, cuentas }) => ({ formato, codigo, cuentas: JSON.stringify(cuentas.map(({ cuenta, tipo }) => ({ cuenta, tipo }))) }),
    faltantesDe: ({ formato, codigo, cuentas }) => faltantes([
        ["formato", "Escoja el formato", formato === ""],
        ["codigo", "Escoja el concepto", codigo === ""],
        ["cuentas", "Agregue al menos una cuenta.", cuentas.length === 0],
        ["cuentas", "Escoja el valor que toma cada cuenta.", cuentas.some(({ tipo }) => tipo === "")],
    ]),
};
