/** Parametrización > Contabilidad > Parametros Cierre: una sola pantalla, porque es un solo registro (docs/es/contabilidad/parametros-cierre.md). */
import { montarVer } from "../../Nomina/comun/pantallas.js";
import { escogida } from "../comun/cuentas.js";
import { CuentasCierre, api } from "./formulario.js";

const aCada = (cuentas, cambio) => Object.fromEntries(Object.entries(cuentas).map(([campo, cuenta]) => [campo, cambio(cuenta)]));

const CIERRE = {
    api,
    icono: "settings",
    vacio: () => ({}),
    desdeServidor: (cuentas) => aCada(cuentas, escogida),
    paraServidor: (form) => aCada(form, (cuenta) => cuenta?.code ?? ""),
    faltantesDe: () => ({}),
};

montarVer(CIERRE, {
    Formulario: CuentasCierre,
    nota: "Las cuentas que usan los cierres contables. Lo que guarde se usa en los cierres nuevos; los ya guardados no cambian.",
    notaLectura: "Solo puede consultar los parámetros.",
    etiqueta: null,
});
