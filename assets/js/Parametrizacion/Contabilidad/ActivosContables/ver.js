/** Programación contable > Activos fijos: Ver, y Editar para quien tiene permiso (docs/es/contabilidad/programacion-contable.md). */
import { montarVer } from "../../Nomina/comun/pantallas.js";
import { ACTIVO, TIPO } from "./activo.js";
import { FormularioActivo } from "./formulario.js";

montarVer(ACTIVO, {
    Formulario: FormularioActivo,
    nota: "Para cambiar las cuentas desde un día, agregue filas con esa fecha y deje las anteriores. Lo ya contabilizado no cambia.",
    notaLectura: "Solo puede consultar las cuentas.",
    datos: ({ tipo, nombre }) => [{ label: "Se usa en", value: TIPO }, { label: "Tipo de activo", value: `${tipo} ${nombre}`.trim() }],
    etiqueta: "Registro",
});
