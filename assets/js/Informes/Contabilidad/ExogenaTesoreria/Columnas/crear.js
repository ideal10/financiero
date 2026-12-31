/** Exógena Tesorería > Columnas 2276: Crear (docs/es/contabilidad/exogena-tesoreria-formatos.md). */
import { montarCrear } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { COLUMNA } from "./columna.js";
import { FormularioColumna } from "./formulario.js";

montarCrear(COLUMNA, { Formulario: FormularioColumna, nota: "No puede repetir el código ni el nombre de otra columna. Los campos con * son obligatorios." });
