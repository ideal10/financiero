/**
 * Tesorería > Informes > Informes de Tesorería, Informes de Retenciones y Reporte
 * de actividad ICA. Todos usan esta pantalla; la vista solo dibuja los filtros de cada uno. Los datos
 * vienen de app/Http/Controllers/Tesoreria/Informes/InformesController.php (ver
 * docs/es/tesoreria/informes-tesoreria.md, informes-retenciones.md e informe-actividad-ica.md).
 */
import { SelectorTercero } from "../../Components/selector_tercero.js";
import { formatNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { ymd } from "../../utils/buscador.js";
import { ventanaCuentas } from "../cuentas_bancarias.js";
import { deLaDireccion, finAnio, finMes, inicioAnio, inicioMes, tablaInforme } from "../tabla_informe.js";

const { dataset } = document.getElementById("datos-informe");
const inicial = JSON.parse(dataset.inicial);
const urlBase = inicial.url + "/";
const cuentas = Object.freeze(JSON.parse(dataset.cuentas));

/** Un documento guarda la cuenta por su número; las que no lo tienen salen con su cuenta contable. */
const numeroCuenta = (cuenta) => cuenta.number || cuenta.account;

const app = {
    mixins: [ventanaCuentas, tablaInforme({ urlDatos: urlBase + "datos", urlExportar: urlBase + "exportar" })],
    components: { SelectorTercero },
    data() {
        const finPeriodo = inicial.anual ? finAnio : finMes;
        const cuenta = deLaDireccion("cuenta");
        return {
            strInforme: inicial.informe,
            objFiltros: {
                ...(inicial.corte ? {} : { fecha_inicial: deLaDireccion("fecha_inicial", inicial.anual ? inicioAnio : inicioMes) }),
                fecha_final: deLaDireccion("fecha_final", inicial.corte ? ymd(new Date()) : finPeriodo),
                tipo: deLaDireccion("tipo"),
                estado: deLaDireccion("estado", inicial.estado),
                concepto: deLaDireccion("concepto"),
                tercero: deLaDireccion("tercero"),
                cuenta,
                texto: deLaDireccion("texto"),
            },
            isSolo: deLaDireccion("solo", inicial.solo ? "1" : "0") === "1",
            strTercero: inicial.tercero,
            arrCuentas: cuentas,
            objCuenta: cuentas.find((fila) => cuenta !== "" && numeroCuenta(fila) === cuenta) ?? null,
            urlTerceros: urlBase + "terceros",
            intRegistros: 0,
        };
    },
    computed: {
        /** Los totales de la tabla principal, que no cambian con la pestaña. */
        textoResumen() {
            const { columns, totals } = this.arrTablas[0];
            const valores = totals.map((valor, i) => `${columns[columns.length - totals.length + i].title} $${formatNumber(valor)}`);
            return [`${this.intRegistros.toLocaleString("en-US")} ${this.intRegistros === 1 ? "registro" : "registros"}`, ...valores].join(" · ");
        },
    },
    mounted() {
        if (deLaDireccion("fecha_final") !== "") {
            this.generar();
        }
    },
    methods: {
        /** Los filtros como los lee Modules\Tesoreria\Informe\ConsultaInforme. */
        filtros() {
            return { informe: this.strInforme, ...this.objFiltros, solo: this.isSolo ? "1" : "0" };
        },

        /** Abre otro informe con las mismas fechas, si ya se había generado este. */
        cambiarInforme(informe) {
            const { fecha_inicial: desde, fecha_final: hasta } = this.objGenerado ?? {};
            const params = new URLSearchParams(Object.entries({ fecha_inicial: desde, fecha_final: hasta }).filter(([, valor]) => valor));
            window.location.href = urlBase + informe + (params.size ? "?" + params.toString() : "");
        },

        elegirTercero(tercero) {
            this.objFiltros.tercero = tercero?.document ?? "";
            this.strTercero = tercero?.name ?? "";
        },

        elegirCuenta(cuenta) {
            this.objCuenta = cuenta;
            this.objFiltros.cuenta = cuenta === null ? "" : numeroCuenta(cuenta);
            this.isModalCuentas = false;
        },

        async generar() {
            const objData = await this.pedirInforme();
            if (objData === null) {
                return;
            }
            this.intRegistros = objData.registros;
            const { informe, ...filtros } = this.objGenerado;
            this.guardarDireccion(urlBase + informe, filtros);
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
