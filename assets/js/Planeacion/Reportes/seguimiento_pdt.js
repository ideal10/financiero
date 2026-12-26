/**
 * Planeación > Reportes > Seguimiento PDT. Los datos, el PDF y el Excel vienen de
 * app/Http/Controllers/Planeacion/Reportes/SeguimientoPdtController.php
 * (ver docs/es/planeacion/seguimiento-pdt.md).
 */
import { seguimientoComun } from "./seguimiento_pdt_comun.js";

const COLUMNAS = [
    { campo: "definitivo", nombre: "Presupuesto", ayuda: "El presupuesto definitivo de los proyectos en la meta" },
    { campo: "rp", nombre: "Comprometido", ayuda: "RP, sin lo reversado" },
    { campo: "cxp", nombre: "Obligado", ayuda: "Obligaciones y nóminas" },
    { campo: "egreso", nombre: "Pagado", ayuda: "Egresos" },
];

Vue.createApp({
    mixins: [seguimientoComun(base_url + "/planeacion/reportes/seguimiento-pdt/")],
    data() {
        return {
            modos: { metas: "Por meta", resumen: "Resumen" },
            grupos: { linea: "Línea estratégica", sector: "Sector", programa: "Programa", responsable: "Responsable" },
            columnas: COLUMNAS,
            clases: { N: "badge-danger", A: "badge-warning", C: "badge-success", S: "badge-info", X: "badge-warning" },
            strAyudaTexto: "Meta, indicador, producto, BPIN o proyecto",
            strModo: "metas",
            strGrupo: "linea",
            arrMetas: [],
            objResumenes: {},
            objTotal: {},
            strVacio: "No hay metas con estos filtros.",
        };
    },
    computed: {
        arrResumen() {
            return this.objResumenes[this.strGrupo] ?? [];
        },
    },
    methods: {
        filtrosPropios() {
            return { recursos: "" };
        },

        recibir(respuesta) {
            this.arrMetas = respuesta.metas;
            this.objTotal = respuesta.total;
            this.objResumenes = respuesta.resumenes;
        },

        vacio() {
            return !this.arrMetas.length;
        },

        alExportar() {
            return this.strModo === "resumen" ? { grupo: this.strGrupo } : {};
        },
    },
}).mount("#myapp");
