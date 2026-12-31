/** Exógena Tesorería > Documento origen: el menú de sus pantallas (docs/es/contabilidad/exogena-tesoreria.md). */
import { page } from "../../../stylebook/index.js";
import { enlace, montarMenu } from "../../../Contabilidad/Reportes/comun/menu_reportes.js";
import { RUTA } from "./comun/api.js";

const opcion = (ruta, ...tarjeta) => enlace(`${RUTA}/${ruta}`, ...tarjeta);

/** Un formato que se guarda abre en Crear, y en Buscar para quien no puede crear. */
const formato = (ruta, ...tarjeta) => opcion(`${ruta}/${page.screen.puedeCrear ? "crear" : "buscar"}`, ...tarjeta);

montarMenu(page.screen.titulo, [
    {
        titulo: "Formatos que se generan y se guardan",
        reportes: [
            opcion("columnas-2276/buscar", "Columnas 2276", "grid", "Los códigos internos y sus variables de pago de nómina."),
            formato("formato-1001-2276", "Formato 1001 - Parafiscales", "document", "Los pagos de parafiscales y seguridad social."),
            formato("formato-1001", "Formato 1001", "document", "Los pagos y sus retenciones."),
            formato("formato-1009", "Formato 1009", "document", "Las cuentas por pagar al cierre del año."),
            formato("formato-2276", "Formato 2276", "document", "Los pagos de nómina."),
        ],
    },
    {
        titulo: "Impuestos",
        reportes: [
            opcion("formato-1476", "Formato 1476 - Predial", "home", "Los predios y su impuesto en una vigencia."),
            opcion("formato-1481", "Formato 1481 - Industria y comercio", "building", "Las declaraciones pagadas en una vigencia."),
        ],
    },
    {
        titulo: "Certificados de ingresos y retenciones por rentas de trabajo y pensiones",
        reportes: [
            opcion("certificado-220", "Certificado de la exógena 2276", "receipt"),
            opcion("certificado-220-1001", "Certificado de la exógena 1001", "receipt"),
        ],
    },
], "document");
