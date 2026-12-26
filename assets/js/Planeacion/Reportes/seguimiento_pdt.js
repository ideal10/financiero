/**
 * Planeación > Reportes > Seguimiento PDT. Los datos, el PDF y el Excel vienen de
 * app/Http/Controllers/Planeacion/Reportes/SeguimientoPdtController.php
 * (ver docs/es/planeacion/seguimiento-pdt.md).
 */
import { dinero } from "../Procesos/ciclo_comun.js";

const URL_REPORTE = base_url + "/planeacion/reportes/seguimiento-pdt/";
/** SeguimientoSearch::CUATRIENIO. */
const CUATRIENIO = "todas";
const LISTAS = [
    { campo: "linea", nombre: "Línea estratégica", opciones: "lineas", todos: "Todas" },
    { campo: "sector", nombre: "Sector", opciones: "sectores", todos: "Todos" },
    { campo: "programa", nombre: "Programa", opciones: "programas", todos: "Todos" },
    { campo: "responsable", nombre: "Responsable", opciones: "responsables", todos: "Todos" },
];
const COLUMNAS = [
    { campo: "definitivo", nombre: "Presupuesto", ayuda: "El presupuesto definitivo de los proyectos en la meta" },
    { campo: "rp", nombre: "Comprometido", ayuda: "RP, sin lo reversado" },
    { campo: "cxp", nombre: "Obligado", ayuda: "Obligaciones y nóminas" },
    { campo: "egreso", nombre: "Pagado", ayuda: "Egresos" },
];

const filtrosIniciales = (plan, vigencia) => ({ plan, vigencia, texto: "", linea: "", sector: "", programa: "", responsable: "", recursos: "", estado: "" });
const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

Vue.createApp({
    data() {
        return {
            modos: { metas: "Por meta", resumen: "Resumen" },
            grupos: { linea: "Línea estratégica", sector: "Sector", programa: "Programa", responsable: "Responsable" },
            listas: LISTAS,
            columnas: COLUMNAS,
            clases: { N: "badge-danger", A: "badge-warning", C: "badge-success", S: "badge-info", X: "badge-warning" },
            strModo: "metas",
            strGrupo: "linea",
            isLoading: true,
            isFiltrosOcultos: false,
            strRadiografia: "",
            arrPlanes: [],
            objFiltros: filtrosIniciales("", ""),
            /** Los de lo que está en la tabla. */
            objBuscado: null,
            objOpciones: {},
            objEstados: {},
            arrMetas: [],
            objResumenes: {},
            objTotal: {},
            arrAvisos: [],
            strVacio: "No hay metas con estos filtros.",
            /** La última consulta: la respuesta de una anterior no la reemplaza. */
            intConsulta: 0,
        };
    },
    computed: {
        arrVigencias() {
            return this.arrPlanes.find((plan) => plan.id === this.objFiltros.plan)?.vigencias ?? [];
        },
        /** Lo que está en la tabla es de todo el cuatrienio. */
        isCuatrienio() {
            return this.objBuscado?.vigencia === CUATRIENIO;
        },
        intTodas() {
            return Object.values(this.objEstados).reduce((total, cantidad) => total + cantidad, 0);
        },
        arrResumen() {
            return this.objResumenes[this.strGrupo] ?? [];
        },
    },
    mounted() {
        this.strRadiografia = this.$refs.radiografia.value;
        this.arrPlanes = JSON.parse(this.$refs.planes.value);
        // Sin plan ni vigencia, el servidor elige los del año actual.
        this.generar();
    },
    methods: {
        dinero,

        porcentaje(fraccion) {
            return fraccion === null || fraccion === undefined ? "—" : (fraccion * 100).toFixed(2) + " %";
        },

        /** Con un sector elegido, solo sus programas. */
        opcionesDe(lista) {
            const opciones = this.objOpciones[lista.opciones] ?? [];

            return lista.campo === "programa" ? opciones.filter((opcion) => opcion.codigo.startsWith(this.objFiltros.sector)) : opciones;
        },

        /** Quita los filtros; el plan y la vigencia quedan. */
        limpiar() {
            this.objFiltros = filtrosIniciales(this.objFiltros.plan, this.objFiltros.vigencia);
            this.generar();
        },

        /** Las vigencias y las opciones son de cada plan. */
        cambiarPlan() {
            this.objFiltros = filtrosIniciales(this.objFiltros.plan, "");
            this.generar();
        },

        cambiarSector() {
            if (!this.objFiltros.programa.startsWith(this.objFiltros.sector)) {
                this.objFiltros.programa = "";
            }
            this.generar();
        },

        elegirEstado(estado) {
            this.objFiltros.estado = estado;
            this.generar();
        },

        async generar() {
            const consulta = ++this.intConsulta;
            const buscado = { ...this.objFiltros };
            this.isLoading = true;
            const respuesta = await this.pedir(buscado);
            if (consulta !== this.intConsulta) {
                return;
            }
            this.isLoading = false;
            if (!respuesta.status) {
                alerta(respuesta.msg);
                return;
            }
            this.objFiltros.plan = buscado.plan = respuesta.plan;
            this.objFiltros.vigencia = buscado.vigencia = respuesta.vigencia || CUATRIENIO;
            this.objBuscado = buscado;
            this.arrMetas = respuesta.metas;
            this.objTotal = respuesta.total;
            this.objEstados = respuesta.estados;
            this.objResumenes = respuesta.resumenes;
            this.arrAvisos = respuesta.avisos;
            this.objOpciones = respuesta.opciones;
        },

        async pedir(filtros) {
            const formulario = new FormData();
            Object.entries(filtros).forEach(([campo, valor]) => formulario.append(campo, valor));
            try {
                return await (await fetch(URL_REPORTE + "datos", { method: "POST", body: formulario })).json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        urlProyecto(proyecto) {
            return this.strRadiografia + encodeURIComponent(proyecto.bpin) + "?vigencia=" + proyecto.vigencia;
        },

        /** Lo que está en la tabla, en el modo de la pantalla. */
        exportar(formato) {
            if (this.isLoading || !this.arrMetas.length) {
                alerta("No puede exportar sin datos.");
                return;
            }
            const grupo = this.strModo === "resumen" ? { grupo: this.strGrupo } : {};
            window.open(URL_REPORTE + formato + "?" + new URLSearchParams({ ...this.objBuscado, ...grupo }).toString(), "_blank");
        },
    },
}).mount("#myapp");
