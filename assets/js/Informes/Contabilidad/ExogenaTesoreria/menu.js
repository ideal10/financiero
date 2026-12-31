/** Informes > Contabilidad > Formatos Exógena Tesorería: el menú (docs/es/contabilidad/exogena-tesoreria.md). */
import { page } from "../../../stylebook/index.js";
import { enlace, montarMenu } from "../../../Contabilidad/Reportes/comun/menu_reportes.js";
import { RUTA } from "./comun/api.js";

montarMenu(page.screen.titulo, [{
    reportes: [enlace(`${RUTA}/documento-origen`, "Documento origen", "document", "Los formatos, las columnas y los certificados que salen de los documentos de Tesorería.")],
}], "document");
