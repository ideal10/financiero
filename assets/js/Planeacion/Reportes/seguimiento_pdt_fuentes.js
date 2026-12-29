/**
 * Planeación > Reportes > Seguimiento PDT por fuentes. Los datos, el PDF y el
 * Excel vienen de app/Http/Controllers/Planeacion/Reportes/SeguimientoPdtFuentesController.php
 * (ver docs/es/planeacion/seguimiento-pdt-fuentes.md).
 */
import Multiselect from "../../Components/multiselect/multiselect.js";
import MultiselectOption from "../../Components/multiselect/multiselect_option.js";
import { seguimientoComun } from "./seguimiento_pdt_comun.js";

const COLUMNAS = [
    { campo: "definitivo", nombre: "Presupuesto", ayuda: "El presupuesto definitivo" },
    { campo: "certificado", nombre: "Certificado", ayuda: "El valor de los certificados de proyecto vigentes" },
    { campo: "rp", nombre: "Comprometido", ayuda: "RP, sin lo reversado" },
    { campo: "cxp", nombre: "Obligado", ayuda: "Obligaciones y nóminas" },
    { campo: "egreso", nombre: "Pagado", ayuda: "Egresos" },
    { campo: "por_comprometer", nombre: "Por comprometer", ayuda: "Presupuesto menos comprometido" },
];

Vue.createApp({
    components: { multiselect: Multiselect, "multiselect-option": MultiselectOption },
    mixins: [seguimientoComun(base_url + "/planeacion/reportes/seguimiento-pdt-fuentes/")],
    data() {
        return {
            modos: { fuentes: "Por fuente", metas: "Por meta" },
            columnas: COLUMNAS,
            clases: { N: "badge-danger", E: "badge-warning", P: "badge-success" },
            strAyudaTexto: "Fuente, meta, indicador, BPIN o proyecto",
            strModo: "fuentes",
            arrTipos: [],
            arrMetas: [],
            objTotal: {},
            strVacio: "No hay recursos con estos filtros.",
        };
    },
    methods: {
        filtrosPropios() {
            return { fuente: [], tipo: "" };
        },

        /** La lista se cierra también sin cambiar nada. */
        alCerrarFuentes() {
            if (JSON.stringify(this.objFiltros.fuente) !== JSON.stringify(this.objBuscado?.fuente)) {
                this.generar();
            }
        },

        /** Las metas y los proyectos de una fuente. */
        verFuente(codigo) {
            this.objFiltros = { ...this.objFiltros, fuente: [codigo] };
            this.strModo = "metas";
            this.generar();
        },

        recibir(respuesta) {
            this.arrTipos = respuesta.tipos;
            this.arrMetas = respuesta.metas;
            this.objTotal = respuesta.total;
        },

        vacio() {
            return !this.arrMetas.length;
        },

        alExportar() {
            return { modo: this.strModo };
        },
    },
}).mount("#myapp");
