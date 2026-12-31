/** Contratación > Reportes > Reporte Contratos (docs/es/contratacion/reporte-contratos.md). Los datos vienen de Modules\Contratacion\ReporteContratos. */
import { alert, mountScreen, openDocument, page, server } from "../../stylebook/index.js";
import { opcionesDe, pesos, porciento, recortar, situacionDe } from "../comun/contratos.js";
import { aplanar, columnasDe, opcionesDeAlertas, parte } from "./comun.js";
import { VentanaContrato } from "./detalle.js";
import { GraficasReporte } from "./graficas.js";
import { SeccionSgp } from "./sgp.js";

const { computed, reactive, ref } = Vue;
const { listas, clases, situaciones, cifras, fecha_inicial, fecha_final } = page.screen;
const api = server("contratacion/reportes/contratos");

const CIFRAS = columnasDe(cifras);
const CONTRATOS = [
    { key: "numero", label: "Contrato", align: "center", nowrap: true, fit: true, sortable: true },
    { key: "contratista", label: "Contratista", width: "15rem", sortable: true },
    { key: "objeto", label: "Objeto", width: "22rem" },
    { key: "terminacion", label: "Plazo", align: "center", nowrap: true, fit: true },
    { key: "estado", label: "Estado", align: "center", nowrap: true, fit: true },
    // Las otras cuatro cifras van debajo de estas: ocho columnas no caben.
    ...columnasDe(cifras, ["total", "compromiso", "obligacion", "pago"]),
    { key: "alertas", label: "Por revisar", align: "center", fit: true },
];
const CONTRATISTAS = [
    { key: "documento", label: "Documento", align: "center", nowrap: true, fit: true, sortable: true },
    { key: "contratista", label: "Contratista", sortable: true },
    { key: "contratos", label: "Contratos", align: "center", fit: true, sortable: true },
    { key: "parte", label: "% de lo contratado", align: "right", nowrap: true, fit: true, sortable: true, format: porciento },
    ...CIFRAS,
];

const vacios = () => ({
    fecha_inicial, fecha_final, texto: "", clase: "contratos", tipo: [], modalidad: [], supervisor: [], dependencia: [],
    /** Uno o ninguno, en los botones; el servidor lo recibe como lista. */
    estado: "", alerta: [], participacion: [], recurso: [], alerta_sgp: [],
});

mountScreen({
    components: { GraficasReporte, SeccionSgp, VentanaContrato },
    setup() {
        const filtros = reactive(vacios());
        const seccion = ref("contratos");
        const resultado = ref(null);
        /** Los de la última consulta: con ellos salen el PDF y el Excel. */
        const pedido = ref(null);
        const isCargando = ref(false);
        const elegido = ref(null);
        const isAbierto = ref(false);
        let pregunta = 0;

        async function consultar() {
            const mia = ++pregunta;
            const enviados = aplanar({ ...filtros, estado: filtros.estado ? [filtros.estado] : [] });
            isCargando.value = true;
            const respuesta = await api.post("datos", enviados, { quiet: true });
            // Llegó tarde: ya se preguntó otra cosa.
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

        const contratos = computed(() => resultado.value?.contratos ?? []);
        const sgp = computed(() => resultado.value?.sgp);
        const totales = computed(() => resultado.value?.totales ?? {});

        return {
            filtros, seccion, resultado, isCargando, elegido, isAbierto, consultar, contratos, sgp, totales, listas, situacionDe, pesos, porciento, recortar, parte, CONTRATOS, CONTRATISTAS,
            clases: opcionesDe(clases),
            secciones: computed(() => [
                { value: "contratos", label: "Contratos", icon: "contract", count: contratos.value.length },
                { value: "sgp", label: "Con recursos del SGP", icon: "money", count: sgp.value?.contratos.length ?? 0 },
                { value: "contratistas", label: "Por contratista", icon: "users", count: resultado.value?.contratistas.length ?? 0 },
                { value: "graficas", label: "Gráficas", icon: "chart" },
            ]),
            estados: computed(() => {
                const cuantos = resultado.value?.conteos.estados ?? {};
                return [{ value: "", label: "Todos", count: Object.values(cuantos).reduce((suma, uno) => suma + uno, 0) }, ...Object.keys(situaciones).filter((estado) => cuantos[estado] || estado === filtros.estado).map((estado) => ({ value: estado, label: estado, count: cuantos[estado] ?? 0 }))];
            }),
            alertas: computed(() => opcionesDeAlertas(resultado.value?.conteos.alertas ?? [], filtros.alerta)),
            contratistas: computed(() => (resultado.value?.contratistas ?? []).map((fila) => ({ ...fila, parte: parte(fila.total, totales.value.total) }))),
            fuentes: computed(() => sgp.value?.fuentes[elegido.value?.id] ?? []),
            corte: computed(() => pedido.value?.fecha_final ?? fecha_final),
            limpiar() {
                Object.assign(filtros, vacios());
                consultar();
            },
            abrir({ id }) {
                elegido.value = contratos.value.find((contrato) => contrato.id === id);
                isAbierto.value = true;
            },
            exportar(formato) {
                const filas = seccion.value === "sgp" ? sgp.value?.contratos : contratos.value;
                if (filas?.length) {
                    openDocument(api.urlOf(formato), { ...pedido.value, seccion: seccion.value });
                } else {
                    alert({ title: "No puede exportar sin datos.", tone: "warning" });
                }
            },
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title title="Reporte de contratos" icon="contract" />
                <ui-filters :loading="isCargando" @search="consultar" @clear="limpiar">
                    <period-field v-model:from="filtros.fecha_inicial" v-model:to="filtros.fecha_final" class="ui-span-3" label="Fecha del registro (la final es la de corte)" />
                    <ui-input v-model="filtros.texto" class="ui-span-2" label="Buscar" type="search" placeholder="Número, contratista, objeto, SECOP, CDP 45 o RP 45" />
                    <ui-segmented v-model="filtros.clase" class="ui-span-auto" label="Mostrar" :options="clases" @update:model-value="consultar" />
                    <template #more>
                        <ui-form-row>
                            <ui-combobox v-model="filtros.tipo" label="Tipo" multiple clearable :max-tags="1" placeholder="Todos" :options="listas.tipo" @update:model-value="consultar" />
                            <ui-combobox v-model="filtros.modalidad" label="Modalidad" multiple clearable :max-tags="1" placeholder="Todas" :options="listas.modalidad" @update:model-value="consultar" />
                            <ui-combobox v-model="filtros.supervisor" label="Supervisor" multiple clearable :max-tags="1" placeholder="Todos" :options="listas.supervisor" @update:model-value="consultar" />
                            <ui-combobox v-model="filtros.dependencia" label="Dependencia" multiple clearable :max-tags="1" placeholder="Todas" :options="listas.dependencia" @update:model-value="consultar" />
                            <ui-combobox v-model="filtros.alerta" label="Por revisar" multiple clearable :max-tags="1" placeholder="Todo" :options="alertas" @update:model-value="consultar" />
                        </ui-form-row>
                        <ui-segmented v-model="filtros.estado" label="Estado" :options="estados" @update:model-value="consultar" />
                    </template>
                </ui-filters>
                <ui-segmented v-model="seccion" aria-label="Sección del reporte" :options="secciones" />
                <ui-skeleton v-if="!resultado && isCargando" height="24rem" />
                <template v-else-if="resultado && seccion === 'contratos'">
                    <div class="ui-stats">
                        <ui-stat label="Contratado" :value="totales.total" format="money" :note="'Adiciones ' + porciento(parte(totales.adiciones, totales.total))" />
                        <ui-stat label="Comprometido" :value="totales.compromiso" format="money" :note="porciento(parte(totales.compromiso, totales.total)) + ' de lo contratado'" />
                        <ui-stat label="Ejecutado" :value="totales.obligacion" format="money" :note="porciento(parte(totales.obligacion, totales.compromiso)) + ' de lo comprometido'" />
                        <ui-stat label="Por ejecutar" :value="totales.saldo" format="money" />
                        <ui-stat label="Pagado" :value="totales.pago" format="money" />
                    </div>
                    <ui-table fill caption="Contratos" :columns="CONTRATOS" :rows="contratos" :loading="isCargando" client-sort openable open-text="Doble clic para ver sus registros, RP y pagos" :totals="{ contratista: 'Total', ...totales }" empty="Ningún contrato cumple los filtros." @open="abrir">
                        <template #cell-contratista="{ row, value }">{{ value || 'No está en terceros' }}<span class="ui-secondary">{{ row.documento }}</span></template>
                        <template #cell-objeto="{ row, value }">{{ recortar(value, 70) }}<span class="ui-secondary">{{ row.tipo }}</span></template>
                        <template #cell-terminacion="{ row, value }">{{ row.inicio || '—' }}<br>{{ value || '—' }}<span v-if="value !== row.terminacion_inicial" class="ui-secondary">Con prórroga</span></template>
                        <template #cell-estado="{ row, value }"><ui-status v-bind="situacionDe(value)" /><span class="ui-secondary">Ejecutado {{ porciento(row.ejecutado) }}</span></template>
                        <template #cell-total="{ row, value }">{{ pesos(value) }}<span v-if="row.adiciones" class="ui-secondary">Adiciones {{ pesos(row.adiciones) }}</span></template>
                        <template #cell-obligacion="{ row, value }">{{ pesos(value) }}<span v-if="row.saldo" class="ui-secondary">Faltan {{ pesos(row.saldo) }}</span></template>
                        <template #cell-pago="{ row, value }">{{ pesos(value) }}<span v-if="row.por_pagar" class="ui-secondary">Por pagar {{ pesos(row.por_pagar) }}</span></template>
                        <template #cell-alertas="{ value }"><ui-tooltip v-if="value.length" :text="value.join(', ')"><ui-badge tone="warning" :label="String(value.length)" /></ui-tooltip><template v-else>—</template></template>
                    </ui-table>
                </template>
                <seccion-sgp v-else-if="resultado && seccion === 'sgp'" :sgp="sgp" :filtros="filtros" :total="contratos.length" :cargando="isCargando" @filtrar="consultar" @abrir="abrir" />
                <ui-table v-else-if="resultado && seccion === 'contratistas'" fill row-key="documento" caption="Por contratista" :columns="CONTRATISTAS" :rows="contratistas" :loading="isCargando" client-sort :totals="{ contratista: 'Total', contratos: contratos.length, ...totales }" empty="Ningún contrato cumple los filtros.">
                    <template #cell-contratista="{ value }">{{ value || 'No está en terceros' }}</template>
                </ui-table>
                <div v-else-if="resultado" class="ui-page__body"><graficas-reporte :graficas="resultado.graficas" :contratistas="resultado.contratistas" /></div>
            </div>
            <ventana-contrato v-model="isAbierto" :contrato="elegido" :fuentes="fuentes" :corte="corte" />
        </app-frame>`,
});
