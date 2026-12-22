/** Parametrización > MIPG > Archivo Anexo: see parametro.js and ArchivoAnexoController. */
import { montarParametro } from "./parametro.js";

montarParametro({
    ruta: "archivo-anexo",
    busca: ["code", "name"],
    vacio: () => ({ nombre: "", activo: 1 }),
    desde: (registro) => ({ nombre: registro.name, activo: registro.active ? 1 : 0 }),
    consulta: (registro) => [["Nombre", registro.name]],
    faltan: (form) => (form.nombre.trim() === "" ? ["el nombre"] : []),
});
