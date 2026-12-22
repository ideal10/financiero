/** Parametrización > MIPG > Eventos Agenda: see parametro.js and EventosAgendaController. */
import { montarParametro } from "./parametro.js";

montarParametro({
    ruta: "eventos-agenda",
    busca: ["code", "name", "description"],
    vacio: () => ({ nombre: "", descripcion: "", activo: 1 }),
    desde: (registro) => ({ nombre: registro.name, descripcion: registro.description, activo: registro.active ? 1 : 0 }),
    consulta: (registro) => [
        ["Nombre", registro.name],
        ["Descripción", registro.description],
    ],
    faltan: (form) => (form.nombre.trim() === "" ? ["el nombre"] : []),
});
