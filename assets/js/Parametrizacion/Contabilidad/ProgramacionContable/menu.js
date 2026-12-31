/** Parametrización > Contabilidad > Programación contable: el menú; los grupos los da MenuProgramacion::grupos() (docs/es/contabilidad/programacion-contable.md). */
import { page } from "../../../stylebook/index.js";
import { enlace, montarMenu } from "../../../Contabilidad/Reportes/comun/menu_reportes.js";

const { titulo, grupos } = page.screen;

/** Por la primera palabra del grupo. */
const ICONOS = { Presupuesto: "calculator", "Tesorería": "money", "Gestión": "user", "Almacén": "box", Activos: "home" };

montarMenu(titulo, grupos.map((grupo) => ({
    titulo: grupo.titulo,
    reportes: grupo.opciones.map(({ ruta, nombre }) => enlace(ruta, nombre, ICONOS[grupo.titulo.split(/[ :]/)[0]] ?? "book")),
})), "settings");
