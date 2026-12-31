/** Contratación > Reportes: las columnas las dice el servidor (ReportesQuery), iguales en la pantalla, el PDF y el Excel. */
import { alert, mountScreen, openDocument, page, server } from "../../stylebook/index.js";
import { abrirContrato, opcionesDe, recortar } from "../comun/contratos.js";

const { computed, reactive, ref } = Vue;
const { reportes, listas, clases, expedientes } = page.screen;
const api = server("contratacion/reportes");

const FORMATOS = { amount: { format: "money" }, number: { align: "center", fit: true }, date: { format: "date", align: "center", fit: true }, code: { align: "center", fit: true, nowrap: true }, text: {} };
/** Estos agrupan contratos: sus filas no son uno solo. */
const AGRUPADOS = ["supervisores", "contratistas"];

mountScreen({
    setup() {
        const vacios = () => ({ reporte: reportes[0].value, clase: "contratos", texto: "", fecha_inicial: "", fecha_final: "", tipo: "", modalidad: "", supervisor: "", dependencia: "", alerta: "" });
        const filtros = reactive({ ...vacios(), reporte: new URLSearchParams(window.location.search).get("reporte") ?? "vencimientos" });
        const resultado = ref(null);
        const pedido = ref(null);
        const isCargando = ref(false);
        let pregunta = 0;

        async function consultar() {
            const mia = ++pregunta;
            const enviados = { ...filtros };
            isCargando.value = true;
            const respuesta = await api.post("datos", enviados, { quiet: true });
            if (mia !== pregunta) {
                return;
            }
            isCargando.value = false;
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            pedido.value = enviados;
            resultado.value = respuesta;
        }
        consultar();

        return {
            filtros, resultado, isCargando, consultar, reportes, listas, clases: opcionesDe(clases),
            actual: computed(() => reportes.find(({ value }) => value === filtros.reporte) ?? reportes[0]),
            puedeAbrir: computed(() => expedientes && !AGRUPADOS.includes(pedido.value?.reporte)),
            columnas: computed(() => (resultado.value?.columnas ?? []).map(({ key, titulo, tipo, ancho }) => ({ key, label: titulo, sortable: true, ...FORMATOS[tipo], ...(tipo === "text" && ancho > 40 ? { width: "22rem", format: (texto) => recortar(texto, 90) } : {}) }))),
            filas: computed(() => (resultado.value?.filas ?? []).map((fila, posicion) => ({ ...fila, posicion }))),
            totales: computed(() => (Object.keys(resultado.value?.totales ?? {}).length && resultado.value.filas.length ? resultado.value.totales : null)),
            abrir: ({ id }) => abrirContrato(id),
            limpiar() {
                Object.assign(filtros, vacios(), { reporte: filtros.reporte });
                consultar();
            },
            hacer(formato) {
                if (resultado.value?.filas.length) {
                    openDocument(api.urlOf(formato), pedido.value);
                } else {
                    alert({ title: "No puede exportar sin datos.", tone: "warning" });
                }
            },
        };
    },
    template: `
        <app-frame @action="hacer">
            <div class="ui-page">
                <ui-page-title title="Reportes de contratación" icon="list" />
                <ui-filters @search="consultar" @clear="limpiar">
                    <ui-select v-model="filtros.reporte" class="ui-span-2" label="Reporte" :hint="actual.note" :options="reportes" @update:model-value="consultar" />
                    <ui-input v-model="filtros.texto" class="ui-span-2" label="Buscar" type="search" placeholder="Contratista, objeto, supervisor o SECOP" />
                    <period-field v-model:from="filtros.fecha_inicial" v-model:to="filtros.fecha_final" class="ui-span-3" :label="filtros.reporte === 'novedades' ? 'Fecha de la novedad' : 'Fecha del registro'" :disabled="filtros.reporte !== 'novedades' && filtros.texto !== ''" />
                    <ui-select v-model="filtros.clase" label="Clase" :options="clases" @update:model-value="consultar" />
                    <ui-select v-model="filtros.tipo" label="Tipo" placeholder="Todos" :options="listas.tipo" @update:model-value="consultar" />
                    <ui-select v-model="filtros.modalidad" label="Modalidad" placeholder="Todas" :options="listas.modalidad" @update:model-value="consultar" />
                    <ui-select v-model="filtros.supervisor" label="Supervisor" placeholder="Todos" :options="listas.supervisor" @update:model-value="consultar" />
                    <ui-select v-model="filtros.dependencia" label="Dependencia" placeholder="Todas" :options="listas.dependencia" @update:model-value="consultar" />
                </ui-filters>
                <ui-table fill row-key="posicion" :columns="columnas" :rows="filas" :loading="isCargando" client-sort :totals="totales" :openable="puedeAbrir" open-text="Doble clic para ver la hoja de vida del contrato" empty="Ningún contrato cumple los filtros." @open="abrir" />
            </div>
        </app-frame>`,
});
