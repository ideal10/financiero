/** Parametrización > Nómina > Variables generales: Crear (docs/es/gestion-humana/variables-generales.md). */
import { montarCrear } from "../comun/pantallas.js";
import { AportesGenerales, FormularioGenerales } from "./formulario.js";
import { GENERALES } from "./generales.js";

montarCrear(GENERALES, {
    Formulario: FormularioGenerales,
    Lateral: AportesGenerales,
    nota: "Cree una por cada año, cuando el Gobierno fije los valores. El botón Norma dice de dónde sale cada uno. Los campos con * son obligatorios.",
});
