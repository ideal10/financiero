/** Informes > Contabilidad > Informes Contraloría Departamental: el menú (docs/es/contabilidad/informes-contraloria.md). */
import { page } from "../../../stylebook/index.js";
import { enlace, montarMenu } from "../../../Contabilidad/Reportes/comun/menu_reportes.js";

const opcion = (ruta, ...tarjeta) => enlace(`informes/contabilidad/informes-contraloria/${ruta}`, ...tarjeta);

montarMenu(page.screen.titulo, [{
    reportes: [
        opcion("f01-agr", "F01 AGR - Administración central y regalías", "document", "El balance entre dos fechas, su clasificación y el archivo."),
        opcion("anexo-6", "F01 AGR, anexo 6 - Balance de prueba", "book", "El balance de prueba de un semestre."),
        opcion("f03-cuentas-bancarias", "F03 AGR - Cuentas bancarias", "money", "Los ingresos y saldos de cada cuenta bancaria."),
    ],
}], "chart");
