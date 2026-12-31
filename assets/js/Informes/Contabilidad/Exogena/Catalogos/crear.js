/** Información Exógena > Formatos, Conceptos y Columnas calculadas: Crear (docs/es/contabilidad/informacion-exogena.md). */
import { montarCrear } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { CATALOGO } from "./catalogo.js";
import { FormularioCatalogo } from "./formulario.js";

montarCrear(CATALOGO, { Formulario: FormularioCatalogo, nota: "No puede repetir uno que ya exista, aunque esté inactivo. Los campos con * son obligatorios." });
