/**
 * Tesorería > Herramientas > Declaración de retenciones: por documento, por
 * banco y pagos realizados. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Herramientas/DeclaracionRetencionesController.php
 * (ver docs/es/tesoreria/declaracion-retenciones.md).
 *
 * Los filtros quedan en la dirección: al recargar o compartirla se genera el
 * mismo informe.
 */
import Multiselect from "../../Components/multiselect/multiselect.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import { formatNumber } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { deLaDireccion, finMes, inicioMes, tablaInforme } from "../tabla_informe.js";

const urlBase = base_url + "/tesoreria/herramientas/declaracion-retenciones/";
const datos = document.getElementById("datos-informe").dataset;

const app = {
    mixins: [tablaInforme({ urlDatos: urlBase + "informe", urlExportar: urlBase + "exportar" })],
    components: { multiselect: Multiselect, "multiselect-option": MultiselectOption },
    data() {
        return {
            objInformes: JSON.parse(datos.informes),
            strInforme: JSON.parse(datos.informe),
            arrTodos: JSON.parse(datos.conceptos),
            arrConceptos: deLaDireccion("conceptos").split(",").filter((clave) => clave !== ""),
            objFiltros: {
                fecha_inicial: deLaDireccion("fecha_inicial", inicioMes),
                fecha_final: deLaDireccion("fecha_final", finMes),
                destino: deLaDireccion("destino"),
                clase: deLaDireccion("clase"),
            },
            arrAvisos: [],
            intMovimientos: 0,
            floatTotal: 0,
        };
    },
    computed: {
        /** Los conceptos del destino y la clase elegidos. En los pagos no hay descuentos de nómina. */
        arrOpciones() {
            return this.arrTodos.filter((concepto) =>
                (this.objFiltros.destino === "" || concepto.destinations.includes(this.objFiltros.destino)) &&
                (this.objFiltros.clase === "" || concepto.kind === this.objFiltros.clase) &&
                (this.strInforme !== "pagos" || concepto.kind !== "D"));
        },
        textoResumen() {
            return `${this.intMovimientos} ${this.intMovimientos === 1 ? "registro" : "registros"} por $${formatNumber(this.floatTotal)}`;
        },
    },
    mounted() {
        if (deLaDireccion("fecha_inicial") !== "") {
            this.generar();
        }
    },
    methods: {
        /** Los filtros como los lee Modules\Tesoreria\DeclaracionRetenciones\ConsultaDeclaracion. */
        filtros() {
            return { informe: this.strInforme, ...this.objFiltros, conceptos: [...this.arrConceptos] };
        },

        elegirInforme(informe) {
            if (informe === this.strInforme) {
                return;
            }
            this.strInforme = informe;
            if (informe === "pagos" && this.objFiltros.clase === "D") {
                this.objFiltros.clase = "";
            }
            if (informe === "pagos" && this.objFiltros.destino === "NO") {
                this.objFiltros.destino = "";
            }
            this.alCambiarLista();
            if (this.objGenerado === null) {
                window.history.replaceState(null, "", urlBase + informe);
            } else {
                this.generar();
            }
        },

        /** Quita los conceptos elegidos que ya no están en la lista. */
        alCambiarLista() {
            this.arrConceptos = this.arrConceptos.filter((clave) => this.arrOpciones.some((concepto) => concepto.key === clave));
        },

        async generar() {
            const objData = await this.pedirInforme();
            if (objData === null) {
                return;
            }
            this.strLetras = objData.letras;
            this.arrAvisos = objData.avisos;
            this.intMovimientos = objData.movimientos;
            this.floatTotal = objData.total;
            const { informe, conceptos, ...filtros } = this.objGenerado;
            this.guardarDireccion(urlBase + informe, { ...filtros, conceptos: conceptos.join(",") });
        },
    },
};

const App = Vue.createApp(app);
App.config.globalProperties.$formatNumber = formatNumber;
App.mount("#myapp");
