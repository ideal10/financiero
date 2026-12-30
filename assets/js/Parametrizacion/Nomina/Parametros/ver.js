/** Parametrización > Nómina > Parámetros de nómina: una sola pantalla, porque es un solo registro (docs/es/gestion-humana/parametros-nomina.md). */
import { montarVer } from "../comun/pantallas.js";
import { AportesParametros, PagosParametros } from "./formulario.js";
import { PARAMETROS } from "./parametros.js";

montarVer(PARAMETROS, {
    Formulario: PagosParametros,
    Lateral: AportesParametros,
    nota: "Diga cuál variable de pago o parafiscal usa la nómina para cada cosa. Lo que guarde se usa en las liquidaciones nuevas; las guardadas no cambian.",
    notaLectura: "Solo puede consultar los parámetros.",
    etiqueta: null,
});
