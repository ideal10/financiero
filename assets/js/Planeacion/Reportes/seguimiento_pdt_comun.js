/**
 * Lo que comparten Seguimiento PDT y Seguimiento PDT por fuentes: el plan, la
 * vigencia, los filtros, la consulta y la exportación. Cada pantalla pone
 * `filtrosPropios()` (los suyos, vacíos), `recibir(respuesta)`, `vacio()` y
 * `alExportar()` (lo que va en la URL además de los filtros).
 */
import { dinero } from "../Procesos/ciclo_comun.js";

/** SeguimientoSearch::CUATRIENIO. */
export const CUATRIENIO = "todas";
const LISTAS = [
    { campo: "linea", nombre: "Línea estratégica", opciones: "lineas", todos: "Todas" },
    { campo: "sector", nombre: "Sector", opciones: "sectores", todos: "Todos" },
    { campo: "programa", nombre: "Programa", opciones: "programas", todos: "Todos" },
    { campo: "responsable", nombre: "Dependencia responsable", opciones: "responsables", todos: "Todas" },
];

const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

/** @param {string} url  la del reporte, con "/" al final */
export const seguimientoComun = (url) => ({
    data() {
        return {
            listas: LISTAS,
            isLoading: true,
            isFiltrosOcultos: false,
            strRadiografia: "",
            arrPlanes: [],
            objFiltros: this.filtrosIniciales("", ""),
            /** Los de lo que está en la tabla. */
            objBuscado: null,
            objOpciones: {},
            objEstados: {},
            arrAvisos: [],
            /** La última consulta: la respuesta de una anterior no la reemplaza. */
            intConsulta: 0,
        };
    },
    computed: {
        arrVigencias() {
            return this.arrPlanes.find((plan) => plan.id === this.objFiltros.plan)?.vigencias ?? [];
        },
        /** Los días que puede tener la fecha de corte. */
        objLimites() {
            const cuatrienio = this.objFiltros.vigencia === CUATRIENIO;

            return {
                desde: (cuatrienio ? this.arrVigencias[0] : this.objFiltros.vigencia) + "-01-01",
                hasta: (cuatrienio ? this.arrVigencias.at(-1) : this.objFiltros.vigencia) + "-12-31",
            };
        },
        /** Lo que está en la tabla es de todo el cuatrienio. */
        isCuatrienio() {
            return this.objBuscado?.vigencia === CUATRIENIO;
        },
        intTodas() {
            return Object.values(this.objEstados).reduce((total, cantidad) => total + cantidad, 0);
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

        filtrosIniciales(plan, vigencia) {
            return { plan, vigencia, corte: "", texto: "", linea: "", sector: "", programa: "", responsable: "", estado: "", ...this.filtrosPropios() };
        },

        porcentaje(fraccion) {
            return fraccion === null || fraccion === undefined ? "—" : (fraccion * 100).toFixed(2) + " %";
        },

        /** Con un sector elegido, solo sus programas. */
        opcionesDe(lista) {
            const opciones = this.objOpciones[lista.opciones] ?? [];

            return lista.campo === "programa" ? opciones.filter((opcion) => opcion.codigo.startsWith(this.objFiltros.sector)) : opciones;
        },

        /** Quita los filtros; el plan y la vigencia quedan, y la fecha de corte vuelve a la inicial. */
        limpiar() {
            this.objFiltros = this.filtrosIniciales(this.objFiltros.plan, this.objFiltros.vigencia);
            return this.generar();
        },

        /** Las vigencias y las opciones son de cada plan. */
        cambiarPlan() {
            this.objFiltros = this.filtrosIniciales(this.objFiltros.plan, "");
            return this.generar();
        },

        /** Con otra vigencia, el servidor elige otra vez la fecha de corte. */
        cambiarVigencia() {
            this.objFiltros.corte = "";
            return this.generar();
        },

        cambiarSector() {
            if (!this.objFiltros.programa.startsWith(this.objFiltros.sector)) {
                this.objFiltros.programa = "";
            }
            return this.generar();
        },

        elegirEstado(estado) {
            this.objFiltros.estado = estado;
            return this.generar();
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
            this.objFiltros.corte = buscado.corte = respuesta.corte ?? "";
            this.objBuscado = buscado;
            this.objEstados = respuesta.estados;
            this.arrAvisos = respuesta.avisos;
            this.objOpciones = respuesta.opciones;
            this.recibir(respuesta);
        },

        async pedir(filtros) {
            const formulario = new FormData();
            this.campos(filtros).forEach(([campo, valor]) => formulario.append(campo, valor));
            try {
                return await (await fetch(url + "datos", { method: "POST", body: formulario })).json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        /** Un filtro con varios valores va una vez por cada uno. */
        campos(filtros) {
            return Object.entries(filtros).flatMap(([campo, valor]) => (Array.isArray(valor) ? valor.map((uno) => [campo + "[]", uno]) : [[campo, valor]]));
        },

        urlProyecto(proyecto) {
            return this.strRadiografia + encodeURIComponent(proyecto.bpin) + "?vigencia=" + proyecto.vigencia;
        },

        /** Lo que está en la tabla, en el modo de la pantalla. */
        exportar(formato) {
            if (this.isLoading || this.vacio()) {
                alerta("No puede exportar sin datos.");
                return;
            }
            window.open(url + formato + "?" + new URLSearchParams(this.campos({ ...this.objBuscado, ...this.alExportar() })).toString(), "_blank");
        },
    },
});
