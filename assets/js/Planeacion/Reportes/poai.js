/**
 * Planeación > Reportes > POAI. Los datos, el PDF y el Excel vienen de
 * app/Http/Controllers/Planeacion/Reportes/PoaiController.php
 * (ver docs/es/planeacion/poai.md).
 */
import { dinero } from "../Procesos/ciclo_comun.js";

const URL_REPORTE = base_url + "/planeacion/reportes/poai/";
const LISTAS = [
    { campo: "linea", nombre: "Línea estratégica", opciones: "lineas" },
    { campo: "sector", nombre: "Sector", opciones: "sectores" },
    { campo: "dependencia", nombre: "Dependencia", opciones: "dependencias" },
    { campo: "fuente", nombre: "Fuente", opciones: "fuentes" },
];

const alerta = (texto) => Swal.fire({ icon: "warning", title: "Atención!", text: texto, confirmButtonText: "Continuar" });

Vue.createApp({
    data() {
        return {
            listas: LISTAS,
            modos: { resumido: "Resumido", detallado: "Detallado" },
            strModo: "resumido",
            isLoading: true,
            isFiltrosOcultos: false,
            arrPlanes: [],
            objFiltros: { plan: "", vigencia: "", linea: "", sector: "", dependencia: "", fuente: "" },
            objOpciones: {},
            arrProyectos: [],
            arrAvisos: [],
            intMetas: 0,
            dblTotal: 0,
            strVacio: "No hay recursos con estos filtros.",
            /** La vigencia de hoy, con la que empieza cada plan que la cubre. */
            intVigenciaActual: 0,
            /** La última consulta: la respuesta de una anterior no la reemplaza. */
            intConsulta: 0,
        };
    },
    computed: {
        arrVigencias() {
            return this.arrPlanes.find((plan) => String(plan.id) === this.objFiltros.plan)?.vigencias ?? [];
        },
        /** Las filas del modo detallado: una por proyecto y meta, con sus fuentes juntas. */
        arrMetas() {
            return this.arrProyectos.flatMap((proyecto) => {
                const metas = new Map();
                proyecto.renglones.forEach((renglon) => {
                    const clave = [proyecto.id, renglon.indicador, renglon.meta].join("|");
                    if (!metas.has(clave)) {
                        metas.set(clave, { clave, proyecto, meta: renglon, renglones: [], total: 0 });
                    }
                    metas.get(clave).renglones.push(renglon);
                    metas.get(clave).total += renglon.valor;
                });
                return [...metas.values()];
            });
        },
    },
    async mounted() {
        const respuesta = await this.enviar("planes");
        if (!respuesta.status || !respuesta.planes.length) {
            this.isLoading = false;
            this.strVacio = respuesta.status ? "No hay planes de desarrollo activos." : respuesta.msg;
            return;
        }
        this.arrPlanes = respuesta.planes;
        this.intVigenciaActual = respuesta.vigencia;
        const vigente = this.arrPlanes.find((plan) => plan.vigencias.includes(respuesta.vigencia)) ?? this.arrPlanes[0];
        this.objFiltros.plan = String(vigente.id);
        this.cambiarPlan();
    },
    methods: {
        dinero,

        async enviar(accion, datos = {}) {
            const formulario = new FormData();
            Object.entries(datos).forEach(([campo, valor]) => formulario.append(campo, valor));
            try {
                return await (await fetch(URL_REPORTE + accion, { method: "POST", body: formulario })).json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        cambiarPlan() {
            this.objFiltros.vigencia = String(this.arrVigencias.includes(this.intVigenciaActual) ? this.intVigenciaActual : this.arrVigencias[0]);
            this.limpiar();
        },

        /** Quita los filtros que reducen el reporte; el plan y la vigencia quedan. */
        limpiar() {
            LISTAS.forEach((lista) => (this.objFiltros[lista.campo] = ""));
            this.generar();
        },

        async generar() {
            const consulta = ++this.intConsulta;
            this.isLoading = true;
            const respuesta = await this.enviar("datos", this.objFiltros);
            if (consulta !== this.intConsulta) {
                return;
            }
            this.isLoading = false;
            this.arrProyectos = respuesta.proyectos ?? [];
            this.arrAvisos = respuesta.avisos ?? [];
            this.intMetas = respuesta.metas ?? 0;
            this.dblTotal = respuesta.total ?? 0;
            if (!respuesta.status) {
                alerta(respuesta.msg);
                return;
            }
            this.objOpciones = respuesta.opciones;
        },

        exportar(formato) {
            if (this.isLoading || !this.arrProyectos.length) {
                alerta("No puede exportar sin datos.");
                return;
            }
            window.open(URL_REPORTE + formato + "?" + new URLSearchParams({ ...this.objFiltros, modo: this.strModo }).toString(), "_blank");
        },
    },
}).mount("#myapp");
