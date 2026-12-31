/** Programación contable > Conceptos contables de un tipo: Ver, y Editar para quien tiene permiso (docs/es/contabilidad/programacion-contable.md). */
import { montarVer } from "../../Nomina/comun/pantallas.js";
import { CONCEPTO, TIPO, conPorcentaje } from "./concepto.js";
import { FormularioConcepto } from "./formulario.js";

montarVer(CONCEPTO, {
    Formulario: FormularioConcepto,
    nota: "Rigen las cuentas de la última fecha que no pase de la del documento. Para cambiarlas desde un día, agregue filas con esa fecha y deje las anteriores. Lo ya contabilizado no cambia.",
    notaLectura: "Solo puede consultar el concepto.",
    datos: ({ nombre, porcentaje }) => [{ label: "Tipo", value: TIPO }, { label: "Nombre", value: nombre }, ...(conPorcentaje ? [{ label: "Porcentaje", value: `${porcentaje} %` }] : [])],
    etiqueta: "Concepto",
});
