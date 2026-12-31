/** Informes > Contabilidad > Información Exógena: el menú, en el orden en que se configura (docs/es/contabilidad/informacion-exogena.md). */
import { page } from "../../../stylebook/index.js";
import { enlace, montarMenu } from "../../../Contabilidad/Reportes/comun/menu_reportes.js";
import { RUTA } from "./comun/api.js";

const opcion = (ruta, ...tarjeta) => enlace(`${RUTA}/${ruta}`, ...tarjeta);

montarMenu(page.screen.titulo, [
    {
        titulo: "Catálogos",
        reportes: [
            ...(page.screen.puedeCargar ? [opcion("carga", "Carga de información base", "upload", "Sube de una vez los formatos, los conceptos y las columnas desde un Excel.")] : []),
            opcion("formatos/buscar", "Crear formatos", "document", "El código y el nombre de cada formato de la DIAN."),
            opcion("conceptos/buscar", "Crear conceptos", "list", "Los conceptos de cada formato."),
            opcion("columnas/buscar", "Crear columnas calculadas", "grid", "Las columnas que suman cuentas contables."),
        ],
    },
    {
        titulo: "Configuración",
        reportes: [
            opcion("configurar-conceptos/buscar", "Configurar conceptos creados", "calculator", "Las cuentas de cada concepto y qué valor toma cada una."),
            opcion("configurar-formatos/buscar", "Configurar formatos creados", "settings", "Las columnas de cada formato y en cuál suma cada cuenta."),
        ],
    },
    {
        titulo: "Informe",
        reportes: [opcion("generar", "Generar exógena", "excel", "El informe de un formato en un año, y su Excel.")],
    },
], "document");
