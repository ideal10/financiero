/**
 * Planeación > Reportes > POAI: lo que cada proyecto invierte en la vigencia,
 * por meta y fuente. Los datos, el PDF y el Excel vienen de
 * app/Http/Controllers/Planeacion/Reportes/PoaiController.php
 * (ver docs/es/planeacion/poai.md y docs/es/stylebook.md).
 */
import { alert, mountScreen, page, server } from "../../stylebook/index.js";
import { ResumenPoai } from "./poai/resumen.js";
import { DetallePoai } from "./poai/detalle.js";

const api = server("planeacion/reportes/poai");

const MODOS = [{ value: "resumido", label: "Resumido" }, { value: "detallado", label: "Detallado" }];
const LISTAS = [
    { campo: "linea", nombre: "Línea estratégica", opciones: "lineas" },
    { campo: "sector", nombre: "Sector", opciones: "sectores" },
    { campo: "dependencia", nombre: "Dependencia", opciones: "dependencias" },
    { campo: "fuente", nombre: "Fuente", opciones: "fuentes" },
];

mountScreen({
    components: { ResumenPoai, DetallePoai },
    data: () => ({
        MODOS, LISTAS,
        titulo: page.screen.titulo,
        modo: "resumido",
        isLoading: true,
        planes: [],
        filtros: { plan: "", vigencia: "", linea: "", sector: "", dependencia: "", fuente: "" },
        opciones: {},
        proyectos: [],
        avisos: [],
        metas: 0,
        total: 0,
        vacio: "No hay recursos con estos filtros.",
        /** La vigencia de hoy, con la que empieza cada plan que la cubre. */
        vigenciaActual: 0,
        /** La última consulta: la respuesta de una anterior no la reemplaza. */
        consulta: 0,
    }),
    computed: {
        opcionesDePlan() {
            return this.planes.map(({ id, nombre }) => ({ value: String(id), label: nombre }));
        },
        vigencias() {
            return (this.planes.find((plan) => String(plan.id) === this.filtros.plan)?.vigencias ?? []).map(String);
        },
        totales() {
            return [{ label: "Metas", value: this.metas, format: "number" }, { label: "Total", value: this.total, format: "money", strong: true }];
        },
    },
    async mounted() {
        const respuesta = await api.post("planes", {}, { quiet: true });
        if (!respuesta.status || !respuesta.planes.length) {
            this.isLoading = false;
            this.vacio = respuesta.status ? "No hay planes de desarrollo activos." : respuesta.msg;
            return;
        }
        this.planes = respuesta.planes;
        this.vigenciaActual = respuesta.vigencia;
        const vigente = this.planes.find((plan) => plan.vigencias.includes(respuesta.vigencia)) ?? this.planes[0];
        this.filtros.plan = String(vigente.id);
        this.cambiarPlan();
    },
    methods: {
        opcionesDe(lista) {
            return (this.opciones[lista] ?? []).map(({ codigo, nombre }) => ({ value: codigo, label: nombre }));
        },

        cambiarPlan() {
            const actual = String(this.vigenciaActual);
            this.filtros.vigencia = this.vigencias.includes(actual) ? actual : this.vigencias[0];
            this.limpiar();
        },

        /** Quita los filtros que reducen el reporte; el plan y la vigencia quedan. */
        limpiar() {
            LISTAS.forEach(({ campo }) => { this.filtros[campo] = ""; });
            this.generar();
        },

        async generar() {
            const consulta = ++this.consulta;
            this.isLoading = true;
            const respuesta = await api.post("datos", this.filtros, { quiet: true });
            if (consulta !== this.consulta) {
                return;
            }
            this.isLoading = false;
            this.proyectos = respuesta.proyectos ?? [];
            this.avisos = respuesta.avisos ?? [];
            this.metas = respuesta.metas ?? 0;
            this.total = respuesta.total ?? 0;
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            this.opciones = respuesta.opciones;
        },

        /** @param {"pdf" | "excel"} formato  la acción de la barra, que es también la ruta */
        exportar(formato) {
            if (this.isLoading || !this.proyectos.length) {
                alert({ title: "No puede exportar sin datos.", tone: "warning" });
                return;
            }
            window.open(`${api.urlOf(formato)}?${new URLSearchParams({ ...this.filtros, modo: this.modo })}`, "_blank");
        },
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title :title="titulo" />
                <ui-filters :buttons="false" @search="generar">
                    <ui-alert class="ui-span-full" message="Los recursos que cada proyecto inscrito tiene en el banco para la vigencia, por meta y fuente, con el subtotal de cada proyecto. Detallado muestra la clasificación completa en columnas. El PDF y el Excel salen con los filtros y el modo elegidos." />
                    <ui-segmented v-model="modo" class="ui-span-auto" label="Modo" :options="MODOS" />
                    <ui-select v-model="filtros.plan" class="ui-span-2" label="Plan de desarrollo" required :options="opcionesDePlan" @update:model-value="cambiarPlan" />
                    <ui-select v-model="filtros.vigencia" label="Vigencia" required :options="vigencias" @update:model-value="limpiar" />
                    <ui-select v-for="lista in LISTAS" :key="lista.campo" v-model="filtros[lista.campo]" :label="lista.nombre" placeholder="Todas" :options="opcionesDe(lista.opciones)" @update:model-value="generar" />
                    <ui-button variant="primary" label="Limpiar" :disabled="isLoading" @click="limpiar" />
                    <template v-if="avisos.length" #more>
                        <ui-alert tone="warning" title="Por revisar en el plan completo"><div v-for="aviso in avisos" :key="aviso">{{ aviso }}</div></ui-alert>
                    </template>
                </ui-filters>
                <div class="ui-page__results">
                    <h2 class="ui-page__title">Proyectos <span class="ui-count">{{ proyectos.length }}</span></h2>
                    <ui-summary :items="totales" />
                </div>
                <component :is="modo === 'resumido' ? 'resumen-poai' : 'detalle-poai'" :proyectos="proyectos" :total="total" :vigencia="filtros.vigencia" :loading="isLoading" :empty="vacio" />
            </div>
        </app-frame>`,
});
