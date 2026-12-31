/** Parametrización > Contabilidad > Tipo Comprobantes: Ver, y Editar para quien tiene permiso (docs/es/contabilidad/parametros-tipos-comprobantes.md). */
import { montarVer } from "../../Nomina/comun/pantallas.js";
import { FormularioTipo } from "./formulario.js";
import { TIPO, isReversion } from "./tipo.js";

montarVer(TIPO, {
    Formulario: FormularioTipo,
    nota: "El nombre cambia en todos los informes, también en los de fechas anteriores. El tipo y el que lo reversa se editan por separado.",
    notaLectura: "Solo puede consultar el tipo de comprobante.",
    datos: ({ codigo, nombre, manual, pareja }) => [
        { label: "Nombre", value: nombre },
        { label: isReversion(codigo) ? "Reversa a" : "Se reversa con", value: pareja ?? "Ninguno" },
        { label: "Quién lo hace", value: manual ? "Contabilidad, a mano" : "Un módulo" },
    ],
});
