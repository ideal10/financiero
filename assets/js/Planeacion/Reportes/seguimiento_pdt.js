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
    { campo: "por_comprometer", nombre: "Por comprometer", ayuda: "Presupuesto menos comprometido" },
];
/** Cuánto es cada valor del presupuesto. */
const PORCENTAJES = [
    { campo: "porcentaje_rp", nombre: "% Comp.", ayuda: "Lo comprometido del presupuesto" },
    { campo: "porcentaje_cxp", nombre: "% Oblig.", ayuda: "Lo obligado del presupuesto" },
    { campo: "porcentaje_egreso", nombre: "% Pag.", ayuda: "Lo pagado del presupuesto" },
];
/** ParteSeguimiento. */
const PARTES = {
    fisico: { nombre: "Físico", resumen: "Cantidades certificadas frente a lo programado" },
    financiero: { nombre: "Financiero", resumen: "Presupuesto, compromisos, obligaciones y pagos" },
};

Vue.createApp({
    mixins: [seguimientoComun(base_url + "/planeacion/reportes/seguimiento-pdt/")],
    data() {
        return {
            modos: { metas: "Por meta", resumen: "Resumen" },
            grupos: { linea: "Línea estratégica", sector: "Sector", programa: "Programa", responsable: "Dependencia responsable" },
            partes: PARTES,
            columnas: COLUMNAS,
            porcentajes: PORCENTAJES,
            clases: { critico: "badge badge-danger", bajo: "badge badge-warning", medio: "badge badge-info", satisfactorio: "badge badge-primary", sobresaliente: "badge badge-success", sin_programacion: "" },
            strAyudaTexto: "Meta, indicador, producto, BPIN o proyecto",
            strParte: "fisico",
            strModo: "metas",
            strGrupo: "linea",
            arrMetas: [],
            objResumenes: {},
            objTotal: {},
            strVacio: "No hay metas con estos filtros.",
        };
    },
    computed: {
        isFisico() {
            return this.strParte === "fisico";
        },
        /** El avance financiero es solo de las metas con recursos. */
        arrDeLaParte() {
            return this.isFisico ? this.arrMetas : this.arrMetas.filter((meta) => meta.proyectos.length);
        },
        arrResumen() {
            const grupos = this.objResumenes[this.strGrupo] ?? [];

            return this.isFisico ? grupos : grupos.filter((grupo) => grupo.con_recursos);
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
            return !this.arrDeLaParte.length;
        },

        alExportar() {
            return { parte: this.strParte, ...(this.strModo === "resumen" ? { grupo: this.strGrupo } : {}) };
        },
    },
}).mount("#myapp");
