/** Informes > Contabilidad > Saldos y movimientos CHIP: el menú, en el orden en que se usan (docs/es/contabilidad/chip-parametros.md). */
import { page } from "../../../stylebook/index.js";
import { enlace, montarMenu } from "../../../Contabilidad/Reportes/comun/menu_reportes.js";
import { RUTA } from "./comun/api.js";

const opcion = (ruta, ...tarjeta) => enlace(`${RUTA}/${ruta}`, ...tarjeta);

montarMenu(page.screen.titulo, [
    {
        titulo: "Catálogos y cargas",
        reportes: [
            opcion("importar-cuentas", "Importar cuentas CGN", "upload", "El catálogo de cuentas de la CGN, desde un CSV."),
            opcion("importar-saldos", "Importar saldos del trimestre anterior", "upload", "Los saldos finales que ya se reportaron, desde un Excel."),
            opcion("entidades-reciprocas", "Código único de entidades recíprocas", "building", "Los códigos que la CGN da a las entidades, desde un CSV."),
            opcion("cuentas-reciprocas", "Marcar cuentas entidad recíproca", "edit", "Las cuentas que son operación recíproca con otra entidad."),
        ],
    },
    {
        titulo: "Validaciones",
        reportes: [
            opcion("validar-cuentas", "Validar cuentas CGN", "check", "El balance del periodo y las cuentas que no están en el catálogo de la CGN."),
            opcion("validar-saldos", "Validar saldos finales vs. saldos iniciales", "calculator", "El saldo inicial frente al CHIP del trimestre anterior."),
            opcion("razonabilidad", "Razonabilidad del saldo", "warning", "Las cuentas con saldo contrario a su naturaleza."),
        ],
    },
    {
        titulo: "Formularios para la CGN",
        reportes: [
            opcion("saldos-movimientos", "CGN2005_001 Saldos y movimientos", "document"),
            opcion("variaciones-trimestrales", "CGN2016_01 Variaciones trimestrales significativas", "chart"),
            opcion("reciprocas", "CGN2005_002 Operaciones recíprocas automáticas", "refresh"),
            opcion("reciprocas-acumuladas", "CGN2005_002 Operaciones recíprocas acumuladas", "refresh"),
        ],
    },
], "chart");
