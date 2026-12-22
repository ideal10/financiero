/** Parametrización > MIPG > Tipos de Tareas: see parametro.js and TiposTareaController. */
import { montarParametro } from "./parametro.js";

montarParametro({
    ruta: "tipos-tarea",
    busca: ["code", "name", "description"],
    vacio: () => ({ nombre: "", descripcion: "", responde: 1, tipo_dias: "H", dias: "", adjunto: 0, clase: "N", activo: 1 }),
    desde: (registro) => ({
        nombre: registro.name,
        descripcion: registro.description,
        responde: registro.needs_answer ? 1 : 0,
        tipo_dias: registro.day_type,
        dias: registro.days || "",
        adjunto: registro.needs_file ? 1 : 0,
        clase: registro.classification,
        activo: registro.active ? 1 : 0,
    }),
    consulta: (registro) => [
        ["Nombre", registro.name],
        ["Descripción", registro.description],
        ["Pide respuesta", registro.needs_answer ? "Sí" : "No"],
        ["Plazo", registro.term],
        ["Pide archivo adjunto", registro.file_label],
        ["Clase de PQRSDF", registro.classification_label],
    ],
    faltan: (form) => [
        form.nombre.trim() === "" && "el nombre",
        form.descripcion.trim() === "" && "la descripción",
        form.responde === 1 && form.tipo_dias !== "N" && !(Number(form.dias) > 0) && "el tiempo para responder",
    ].filter(Boolean),
});
