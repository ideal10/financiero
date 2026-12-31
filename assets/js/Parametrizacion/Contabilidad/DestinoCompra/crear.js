/** Parametrización > Contabilidad > Destino de compra: Crear, en las dos listas (docs/es/contabilidad/parametros-destino-compra.md). */
import { montarCrear } from "../../Nomina/comun/pantallas.js";
import { DESTINO } from "./destino.js";
import { FormularioDestino } from "./formulario.js";

montarCrear(DESTINO, { Formulario: FormularioDestino, nota: "El código se asigna al guardar. Al parametrizar con este destino se ofrecen las cuentas de cada fila, de la primera a la última. Los campos con * son obligatorios." });
