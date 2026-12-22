/** Parametrización > MIPG > Áreas: see parametro.js and AreasController. */
import { montarParametro } from "./parametro.js";

montarParametro({
    ruta: "areas",
    busca: ["code", "name"],
    vacio: () => ({ nombre: "" }),
    desde: (registro) => ({ nombre: registro.name }),
    consulta: (registro) => [["Nombre", registro.name]],
    faltan: (form) => (form.nombre.trim() === "" ? ["el nombre"] : []),
});
