/**
 * Planeación > Reportes > Informe SGP. Los datos, el PDF y el Excel vienen de
 * app/Http/Controllers/Planeacion/Reportes/InformeSgpController.php
 * (ver docs/es/planeacion/informe-sgp.md).
 */
import { dinero } from "../Procesos/ciclo_comun.js";

const URL_REPORTE = base_url + "/planeacion/reportes/informe-sgp/";
const LISTAS = [
    { campo: "linea", nombre: "Línea estratégica", opciones: "lineas", todos: "Todas" },
    { campo: "sector", nombre: "Sector", opciones: "sectores", todos: "Todos" },
    { campo: "responsable", nombre: "Responsable", opciones: "responsables", todos: "Todos" },
];
const COLUMNAS_METAS = [
    { campo: "banco", nombre: "Banco", ayuda: "Lo que tiene en el banco de proyectos" },
    { campo: "definitivo", nombre: "Presupuesto", ayuda: "El presupuesto definitivo; en rojo si no es igual al banco" },
    { campo: "rp", nombre: "Comprometido", ayuda: "RP, sin lo reversado" },
    { campo: "cxp", nombre: "Obligado", ayuda: "Obligaciones y nóminas" },
    { campo: "egreso", nombre: "Pagado", ayuda: "Egresos" },
];
const COLUMNAS_FUENTES = [
    { campo: "ingresos", nombre: "Ingresos presupuestados", ayuda: "El presupuesto definitivo de ingresos" },
    { campo: "recaudo", nombre: "Recaudado", ayuda: "Lo que ha entrado en la vigencia" },
    { campo: "inversion", nombre: "Inversión", ayuda: "El presupuesto definitivo de los proyectos" },
    { campo: "funcionamiento", nombre: "Funcionamiento", ayuda: "El presupuesto definitivo que no es de proyectos" },
    { campo: "rp", nombre: "Comprometido", ayuda: "RP de inversión y funcionamiento, sin lo reversado" },
    { campo: "cxp", nombre: "Obligado", ayuda: "Obligaciones y nóminas" },
    { campo: "egreso", nombre: "Pagado", ayuda: "Egresos" },
    { campo: "disponible", nombre: "Sin comprometer", ayuda: "Recaudado menos comprometido" },
];

const filtrosIniciales = (vigencia) => ({ vigencia, participacion: "", recurso: "", texto: "", linea: "", sector: "", responsable: "", estado: "" });
const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

Vue.createApp({
    data() {
        return {
            modos: { metas: "Por meta", fuentes: "Por fuente" },
            listas: LISTAS,
            columnasMetas: COLUMNAS_METAS,
            columnasFuentes: COLUMNAS_FUENTES,
            clases: { N: "badge-danger", E: "badge-warning", P: "badge-success" },
            strModo: "metas",
            isLoading: true,
            isFiltrosOcultos: false,
            strRadiografia: "",
            objFiltros: filtrosIniciales(""),
            /** Los de lo que está en la tabla. */
            objBuscado: null,
            objOpciones: {},
            objEstados: {},
            arrProyectos: [],
            objTotales: {},
            arrParticipaciones: [],
            objTotalesFuentes: {},
            arrAvisos: [],
            strVacio: "No hay recursos del SGP con estos filtros.",
            /** La última consulta: la respuesta de una anterior no la reemplaza. */
            intConsulta: 0,
        };
    },
    computed: {
        intTodos() {
            return Object.values(this.objEstados).reduce((total, cantidad) => total + cantidad, 0);
        },
        intFuentes() {
            return this.arrParticipaciones.reduce((total, participacion) => total + participacion.fuentes.length, 0);
        },
    },
    mounted() {
        this.strRadiografia = this.$refs.radiografia.value;
        this.objFiltros = filtrosIniciales(this.$refs.vigencia.value);
        this.generar();
    },
    methods: {
        dinero,

        porcentaje(fraccion) {
            return fraccion === null || fraccion === undefined ? "—" : (fraccion * 100).toFixed(2) + " %";
        },

        /** Quita los filtros; la vigencia queda. */
        limpiar() {
            this.objFiltros = filtrosIniciales(this.objFiltros.vigencia);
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
            this.objBuscado = buscado;
            this.arrProyectos = respuesta.proyectos;
            this.objTotales = respuesta.totales;
            this.objEstados = respuesta.estados;
            this.arrParticipaciones = respuesta.participaciones;
            this.objTotalesFuentes = respuesta.totales_fuentes;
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

        urlProyecto(bpin) {
            return this.strRadiografia + encodeURIComponent(bpin) + "?vigencia=" + (this.objBuscado?.vigencia ?? "");
        },

        abrir(bpin) {
            if (this.strRadiografia) {
                window.open(this.urlProyecto(bpin), "_blank");
            }
        },

        /** Lo que está en la tabla, en el modo de la pantalla. */
        exportar(formato) {
            const filas = this.strModo === "metas" ? this.arrProyectos : this.arrParticipaciones;
            if (this.isLoading || !filas.length) {
                alerta("No puede exportar sin datos.");
                return;
            }
            window.open(URL_REPORTE + formato + "?" + new URLSearchParams({ ...this.objBuscado, modo: this.strModo }).toString(), "_blank");
        },
    },
}).mount("#myapp");
