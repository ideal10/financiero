/** Parametrización > Nómina > Nivel salarial: Crear (docs/es/gestion-humana/nivel-salarial.md). */
import { montarCrear } from "../comun/pantallas.js";
import { FormularioNivel } from "./formulario.js";
import { NIVEL } from "./nivel.js";

montarCrear(NIVEL, { Formulario: FormularioNivel, nota: "Cada cargo tiene un nivel, y de ahí sale el salario de sus contratos. Los campos con * son obligatorios." });
