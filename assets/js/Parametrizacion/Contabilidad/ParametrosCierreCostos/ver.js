/** Parametrización > Contabilidad > Parametros Cierre Costos: una sola pantalla, porque es una sola lista (docs/es/contabilidad/parametros-cierre-costos.md). */
import { montarVer } from "../../Nomina/comun/pantallas.js";
import { CIERRE_COSTOS } from "./filas.js";
import { FilasCierreCostos } from "./formulario.js";

montarVer(CIERRE_COSTOS, {
    Formulario: FilasCierreCostos,
    nota: "El cierre lleva el saldo de las cuentas que empiezan por la cuenta a cerrar (clase 7) a la de cierre (clase 7), y de esa a la de traslado (clase 6).",
    notaLectura: "Solo puede consultar los parámetros.",
    etiqueta: null,
});
