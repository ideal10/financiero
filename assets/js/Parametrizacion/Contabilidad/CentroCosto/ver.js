/** Parametrización > Contabilidad > Centro Costos: Ver, y Editar para quien tiene permiso (docs/es/contabilidad/parametros-centro-costo.md). */
import { montarVer } from "../../Nomina/comun/pantallas.js";
import { CENTRO } from "./centro.js";
import { FormularioCentro } from "./formulario.js";

montarVer(CENTRO, {
    Formulario: FormularioCentro,
    nota: "Cambiar el tipo cambia los informes, también los de fechas anteriores: el centro externo no entra en los que son solo de la entidad.",
    notaLectura: "Solo puede consultar el centro de costo.",
    datos: ({ codigo, nombre }) => [{ label: "Código", value: codigo }, { label: "Nombre", value: nombre }],
    etiqueta: "Centro",
});
