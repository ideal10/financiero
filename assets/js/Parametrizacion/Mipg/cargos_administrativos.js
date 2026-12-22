/** Parametrización > MIPG > Cargos Administrativos: see parametro.js and CargosAdministrativosController. */
import { montarParametro } from "./parametro.js";

/** The name a list of the form gives a code. */
const nombre = (lista, codigo) => lista.find((opcion) => String(opcion.code) === String(codigo))?.name ?? "";

montarParametro({
    ruta: "cargos-administrativos",
    busca: ["code", "name"],
    vacio: () => ({ nombre: "", jefe: "0", dependencia: "0", nivel: "0", tipo: "0", grado: "0", requisitos: [] }),
    desde: (registro) => ({
        nombre: registro.name,
        jefe: String(registro.boss),
        dependencia: String(registro.dependency),
        nivel: String(registro.level),
        tipo: registro.type,
        grado: String(registro.grade),
        requisitos: [...registro.requirements],
    }),
    enviar: (form) => ({ ...form, requisitos: JSON.stringify(form.requisitos) }),
    consulta: (registro, opciones) => [
        ["Nombre del cargo", registro.name],
        ["Jefe directo", registro.boss === 0 ? "NINGUNO" : nombre(opciones.cargos, registro.boss)],
        ["Dependencia", nombre(opciones.dependencias, registro.dependency)],
        ["Nivel salarial", nombre(opciones.niveles, registro.level)],
        ["Tipo de cargo", nombre(opciones.tipos, registro.type)],
        ["Grado", nombre(opciones.grados, registro.grade)],
        ["Requisitos", opciones.requisitos.flatMap((seccion) => seccion.types).flatMap((tipo) => tipo.requirements)
            .filter((requisito) => registro.requirements.includes(requisito.id)).map((requisito) => requisito.name).join("; ")],
    ],
    faltan: (form) => Object.entries({
        "el nombre": form.nombre.trim() === "",
        "la dependencia": form.dependencia === "0",
        "el nivel salarial": form.nivel === "0",
    }).filter(([, falta]) => falta).map(([campo]) => campo),
});
