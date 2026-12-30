/**
 * Administración > Reportes > Auditoría. Los datos, el PDF y el Excel vienen de
 * app/Http/Controllers/Administracion/Reportes/AuditoriaController.php
 * (ver docs/es/administracion/auditoria.md y docs/es/stylebook.md).
 */
import { mountScreen, openDocument, page, server, toDateInput } from "../../stylebook/index.js";
import { cargarChart } from "../../Presupuesto/Reportes/Otros/expedidos_por_mes.js";
import { api, avisar, numero } from "./auditoria/comun.js";
import { DetalleAuditoria } from "./auditoria/detalle.js";
import { GraficasAuditoria } from "./auditoria/graficas.js";
import { VentanaCasos } from "./auditoria/indicadores.js";
import { TablaRegistros, VentanaRegistros } from "./auditoria/registros.js";

const reportes = server("administracion/reportes");

/** El título de la tarjeta según lo que falta por elegir en los filtros (Desglose.php). */
const DESTACADOS = { modulo: "Módulo más activo", funcion: "Función más utilizada", accion: "Acción más frecuente" };
const PESTANAS = [{ value: "reporte", label: "Reporte" }, { value: "graficas", label: "Graficas Indicadores Auditoria" }];
const TAMANOS = [..."25 50 100 250 500 1000".split(" ").map((cuantos) => ({ value: cuantos, label: cuantos })), { value: "", label: "Todo" }];
const POR_PAGINA = "25";

/** Los filtros con que se abre la pantalla. */
const filtrosIniciales = () => ({
    fecha_inicial: toDateInput(new Date(new Date().getFullYear(), 0, 1)),
    fecha_final: toDateInput(new Date()),
    modulo: "",
    funcion: "",
    accion: "",
    usuario: "",
    consecutivo: "",
});

/** Chart.js se descarga una vez, la primera que se abre la pestaña de gráficas. */
let chart = null;

mountScreen({
    components: { DetalleAuditoria, GraficasAuditoria, TablaRegistros, VentanaCasos, VentanaRegistros },
    data: () => ({
        PESTANAS, TAMANOS,
        titulo: page.screen.titulo,
        isLoading: false,
        filtros: filtrosIniciales(),
        porPagina: POR_PAGINA,
        /** Los filtros de lo que está en pantalla. */
        buscado: null,
        /** La última consulta: la respuesta de una anterior no la reemplaza. */
        consulta: 0,
        modulos: [],
        acciones: [],
        funciones: [],
        todasFunciones: [],
        maximoPdf: 0,
        registros: [],
        pagina: 1,
        paginas: 1,
        resumen: { total: 0, usuarios: 0, destacado: { tipo: "modulo", nombre: "", total: 0, porcentaje: 0, empatados: 0 } },
        isResumenPlegado: false,
        pestana: "reporte",
        graficas: null,
        /** Los filtros de las gráficas que se están pidiendo. */
        pedidos: null,
        vista: { mapa: "fecha", rol: 0, plegado: false },
        /** El indicador de actividad inusual cuyos casos se ven; null con la ventana cerrada. */
        indicador: null,
    }),
    computed: {
        rango() {
            const { fecha_inicial = "", fecha_final = "" } = this.buscado ?? {};
            const fecha = (valor) => valor.split("-").reverse().join("/");
            if (fecha_inicial && fecha_final) {
                return `${fecha(fecha_inicial)} a ${fecha(fecha_final)}`;
            }
            return fecha_inicial ? `Desde ${fecha(fecha_inicial)}` : fecha_final ? `Hasta ${fecha(fecha_final)}` : "Todas las fechas";
        },
        /** Las tarjetas. La tercera es lo que más se repite del primer nivel sin elegir; con los tres elegidos no sale. */
        tarjetas() {
            const { total, usuarios, destacado } = this.resumen;
            const cifra = (valor) => (this.buscado ? valor : "…");
            return [
                { label: "Total de acciones", value: cifra(numero(total)), note: "Registradas con los filtros aplicados" },
                { label: "Usuarios activos", value: cifra(numero(usuarios)), note: "Usuarios distintos con al menos una acción" },
                ...(destacado ? [{ label: DESTACADOS[destacado.tipo], value: cifra(destacado.nombre || "Sin datos"), note: this.notaDestacado }] : []),
            ];
        },
        notaDestacado() {
            const { total, porcentaje, empatados } = this.resumen.destacado;
            if (!total) {
                return this.buscado ? "Sin acciones con estos filtros" : "Cargando…";
            }
            const acciones = `${numero(total)} ${total === 1 ? "acción" : "acciones"} · ${porcentaje}% del total`;
            return empatados ? `${acciones} · empate con ${empatados} más` : acciones;
        },
    },
    watch: {
        pestana() {
            this.pedirGraficas();
        },
    },
    mounted() {
        this.buscar();
        this.pedirOpciones();
    },
    methods: {
        buscar() {
            this.consultar(1, { ...this.filtros });
        },

        /** Otra página, u otro tamaño, de lo ya buscado: no toma los filtros que se estén editando. */
        irA(pagina) {
            this.consultar(pagina, this.buscado ?? { ...this.filtros });
        },

        async consultar(pagina, filtros) {
            const consulta = ++this.consulta;
            this.isLoading = true;
            const respuesta = await api.post("datos", { ...filtros, pagina, por_pagina: this.porPagina }, { quiet: true });
            if (consulta !== this.consulta) {
                return;
            }
            this.isLoading = false;
            if (!respuesta.status) {
                avisar(respuesta.msg);
                return;
            }
            const isNueva = filtros !== this.buscado;
            this.buscado = filtros;
            this.registros = respuesta.data;
            this.pagina = respuesta.page;
            this.paginas = respuesta.total_pages;
            this.resumen = respuesta.resumen;
            if (isNueva) {
                this.graficas = null;
                this.pedirGraficas();
            }
        },

        /** Al abrir la pestaña y al buscar con ella abierta; una sola vez por búsqueda. */
        async pedirGraficas() {
            if (this.pestana !== "graficas" || this.graficas || !this.buscado || this.pedidos === this.buscado) {
                return;
            }
            const filtros = this.buscado;
            this.pedidos = filtros;
            chart ??= cargarChart();
            const [respuesta] = await Promise.all([api.post("graficas", filtros, { quiet: true }), chart]);
            if (filtros !== this.buscado) {
                return;
            }
            this.pedidos = null;
            if (!respuesta.status) {
                avisar(respuesta.msg);
                return;
            }
            this.vista.rol = respuesta.roles[0]?.id ?? 0;
            this.graficas = respuesta;
        },

        async pedirOpciones() {
            const respuesta = await api.post("opciones", {}, { quiet: true });
            if (!respuesta.status) {
                avisar(respuesta.msg);
                return;
            }
            this.modulos = respuesta.modulos.map(({ id, nombre }) => ({ value: id, label: nombre }));
            this.acciones = Object.entries(respuesta.acciones).map(([value, label]) => ({ value, label }));
            this.todasFunciones = respuesta.funciones;
            this.funciones = respuesta.funciones;
            this.maximoPdf = respuesta.maximo_pdf;
        },

        /** Las funciones son las del módulo elegido. */
        async cambiarModulo() {
            this.filtros.funcion = "";
            const { modulo } = this.filtros;
            if (modulo === "") {
                this.funciones = this.todasFunciones;
                return;
            }
            const respuesta = await api.post("funciones", { modulo }, { quiet: true });
            // Se eligió otro módulo, o se limpiaron los filtros, mientras respondía.
            if (modulo !== this.filtros.modulo) {
                return;
            }
            if (!respuesta.status) {
                avisar(respuesta.msg);
                return;
            }
            this.funciones = respuesta.funciones;
        },

        /** Vuelve a los filtros iniciales y busca una sola vez. */
        limpiar() {
            this.filtros = filtrosIniciales();
            this.funciones = this.todasFunciones;
            this.porPagina = POR_PAGINA;
            this.buscar();
        },

        ver(id) {
            this.$refs.detalle.abrir(id);
        },

        verRegistros(encabezado, titulo, filtros) {
            this.$refs.registros.abrir(encabezado, titulo, filtros);
        },

        /** @param {"pdf" | "excel"} formato  la acción de la barra */
        exportar(formato) {
            if (!this.buscado) {
                return;
            }
            if (formato === "pdf" && this.maximoPdf && this.resumen.total > this.maximoPdf) {
                avisar(`El PDF admite hasta ${numero(this.maximoPdf)} registros y hay ${numero(this.resumen.total)}. Use más filtros o descargue el Excel.`);
                return;
            }
            openDocument(reportes.urlOf(`auditoria-${formato}`), this.buscado);
        },
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title icon="history" :title="titulo" />

                <ui-filters :loading="isLoading" @search="buscar" @clear="limpiar">
                    <period-field class="ui-span-3" v-model:from="filtros.fecha_inicial" v-model:to="filtros.fecha_final" label="Fechas" />
                    <ui-select v-model="filtros.modulo" label="Módulo" placeholder="Todo" :options="modulos" @update:model-value="cambiarModulo" />
                    <ui-select class="ui-span-2" v-model="filtros.funcion" label="Función" placeholder="Todo" :options="funciones" />
                    <ui-select v-model="filtros.accion" label="Acción" placeholder="Todo" :options="acciones" />
                    <ui-input class="ui-span-2" v-model="filtros.usuario" label="Usuario" placeholder="Nombre, documento o rol" title="Nombre, documento o rol" />
                    <ui-input v-model="filtros.consecutivo" label="Consecutivo" />
                    <ui-select v-model="porPagina" label="Por página" :options="TAMANOS" @update:model-value="irA(1)" />
                </ui-filters>

                <ui-panel title="Resumen">
                    <template #actions>
                        <ui-badge tone="primary" pill :label="rango" />
                        <ui-button variant="ghost" size="sm" :icon-end="isResumenPlegado ? 'chevron-down' : 'chevron-up'" :label="isResumenPlegado ? 'Mostrar resumen' : 'Ocultar resumen'" :aria-expanded="!isResumenPlegado" @click="isResumenPlegado = !isResumenPlegado" />
                    </template>
                    <div v-show="!isResumenPlegado" class="ui-stats" aria-live="polite">
                        <ui-stat v-for="tarjeta in tarjetas" :key="tarjeta.label" v-bind="tarjeta" tone="primary" />
                    </div>
                </ui-panel>

                <!-- Eran opciones-tarjeta: su equivalente en la librería. -->
                <ui-option-cards v-model="pestana" aria-label="Cómo ver la auditoría" :options="PESTANAS" />
                <!-- El tope en vh deja la tabla entera a la vista, con su encabezado, también en pantallas bajas. -->
                <div v-if="pestana === 'reporte'" class="ui-page__column">
                    <tabla-registros max-height="min(580px, 80vh)" :filas="registros" :cargando="isLoading" @ver="ver" />
                    <ui-pagination :page="pagina" :pages="Math.max(1, paginas)" @change="irA" />
                </div>
                <template v-else>
                    <ui-empty v-if="pedidos || isLoading" icon="chart" title="Consultando estadísticas de auditoría" />
                    <ui-empty v-else-if="!graficas" icon="chart" title="Sin gráficas" text="No se pudieron cargar. Vuelva a buscar para intentarlo de nuevo." />
                    <ui-empty v-else-if="!graficas.tiempo.puntos.length" title="Sin acciones" text="No hay registros con estos filtros." />
                    <graficas-auditoria v-else :graficas="graficas" :total="resumen.total" :rango="rango" :vista="vista" @indicador="indicador = $event" @registros="verRegistros" />
                </template>
            </div>

            <!-- En este orden: cada ventana se abre encima de la que la llamó. -->
            <ventana-casos :indicador="indicador" :rango="rango" @cerrar="indicador = null" @registros="verRegistros" />
            <ventana-registros ref="registros" :filtros="buscado" @ver="ver" />
            <detalle-auditoria ref="detalle" />
        </app-frame>`,
});
