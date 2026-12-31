/** Gestión Humana > Procesos > Nómina: sus opciones, en el orden en que se hace una nómina (docs/es/gestion-humana/menu-nomina.md). */
import { mountScreen, page } from "../../../stylebook/index.js";

const NOMINA = "gestion-humana/procesos/nomina";
const { pendientes } = page.screen;

/** "3 preliquidaciones por pagar", o vacío si no hay. */
const cuantos = (total, uno, varios) => (total ? `${total} ${total === 1 ? uno : varios}` : "");

/**
 * @param {string} ruta  desde nomina/, o completa si empieza en /
 * @param {string} [espera]  lo que está pendiente en ese paso
 */
const opcion = (ruta, name, icon, text, espera = "") => ({ name, icon, text: espera ? `${text} Pendiente: ${espera}.` : text, href: page.url + (ruta.startsWith("/") ? ruta : `/${NOMINA}/${ruta}`) });

const GRUPOS = [
    {
        titulo: "1. Novedades del mes",
        opciones: [
            opcion("descuentos/buscar", "Descuentos", "receipt", "Lo que se descuenta para pagarle a un tercero.", cuantos(pendientes.descuentos, "descuento por revisar", "descuentos por revisar")),
            opcion("vacaciones/buscar", "Vacaciones", "calendar", "Los días que se disfrutan o se compensan en dinero."),
            opcion("incapacidades/buscar", "Incapacidades", "shield", "Los días que reconoce la EPS o la ARL."),
        ],
    },
    {
        titulo: "2. Liquidación",
        opciones: [
            opcion("preliquidacion/buscar", "Preliquidación", "calculator", "Los días y los valores que gana cada persona."),
            opcion("retenciones/buscar", "Aplicar retenciones", "chart", "La retención en la fuente, si alguien la tiene.", cuantos(pendientes.retenciones, "preliquidación sin retención", "preliquidaciones sin retención")),
            opcion("pagos/buscar", "Pago de empleados y descuentos", "money", "Lo que recibe cada persona, con sus aportes y descuentos.", cuantos(pendientes.pagos, "preliquidación por pagar", "preliquidaciones por pagar")),
            opcion("planilla/buscar", "Planilla", "list", "Los aportes a seguridad social y parafiscales.", cuantos(pendientes.planilla, "liquidación con sueldo sin planilla", "liquidaciones con sueldo sin planilla")),
        ],
    },
    {
        titulo: "3. Presupuesto y contabilidad",
        opciones: [
            opcion("solicitud/buscar", "Solicitud de CDP", "send", "Pide a Presupuesto el dinero de la nómina.", cuantos(pendientes.solicitud, "liquidación sin solicitud", "liquidaciones sin solicitud")),
            opcion("aprobar/buscar", "Aprobar liquidación", "success", "Con el CDP y los RP listos, deja la nómina en contabilidad.", cuantos(pendientes.aprobar, "liquidación por aprobar", "liquidaciones por aprobar")),
        ],
    },
    {
        titulo: "Otras opciones",
        opciones: [
            opcion("retroactivos", "Retroactivos", "history", "La diferencia por el aumento del año."),
            opcion("/hum-ams-raw_planillas", "Carga de planilla", "upload", "El archivo del operador de la planilla."),
            opcion("validar", "Validar liquidación", "search", "La liquidación frente al archivo del operador."),
            opcion("/hum-bancosbuscar.php", "Bancos", "building", "Los bancos de las cuentas de los empleados."),
            opcion("/hum-nivelesarlbuscar.php", "Tarifas ARL", "settings", "El porcentaje de cada nivel de riesgo."),
        ],
    },
];

mountScreen({
    setup: () => ({ GRUPOS }),
    template: `
        <app-frame>
            <div class="ui-page">
                <ui-page-title title="Nómina" icon="users" />
                <div class="ui-page__body">
                    <div class="ui-home-panels">
                        <ui-panel plain v-for="{ titulo, opciones } in GRUPOS" :key="titulo" :title="titulo">
                            <div class="ui-modules"><ui-module-card v-for="tarjeta in opciones" :key="tarjeta.href" row v-bind="tarjeta" /></div>
                        </ui-panel>
                    </div>
                </div>
            </div>
        </app-frame>`,
});
