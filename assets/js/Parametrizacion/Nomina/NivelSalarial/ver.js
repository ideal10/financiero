/** Parametrización > Nómina > Nivel salarial: Ver, y Editar para quien tiene permiso (docs/es/gestion-humana/nivel-salarial.md). */
import { montarVer } from "../comun/pantallas.js";
import { CargosNivel, FormularioNivel } from "./formulario.js";
import { NIVEL } from "./nivel.js";

montarVer(NIVEL, {
    Formulario: FormularioNivel,
    Lateral: CargosNivel,
    nota: "Para un año nuevo use Agregar año: así el anterior no cambia. Un salario rige hasta el año en que registre otro. Las liquidaciones guardadas no cambian.",
    notaLectura: "Solo puede consultar el nivel. Un salario rige hasta el año en que se registre otro.",
    datos: ({ nombre }) => [{ label: "Nombre", value: nombre }],
});
