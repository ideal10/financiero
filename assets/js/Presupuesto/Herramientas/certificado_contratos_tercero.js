/**
 * Presupuesto > Herramientas > Certificados de contratos por tercero
 * (docs/es/presupuesto/certificado-contratos-tercero.md). Los contratos vienen de
 * Modules\Contratacion\CertificadoContratos. Abierto con
 * ?documento=&fecha_inicial=&fecha_final=&fecha_expedicion= se genera de una vez.
 */
import { alert, confirm, dateRange, formatNumber, mountScreen, page, server } from "../../stylebook/index.js";
import { CampoTercero } from "../../Contabilidad/Reportes/comun/campo_codigo.js";
import { useObligatorios } from "../../Contabilidad/Reportes/comun/obligatorios.js";
import { bandera, cuantos, pedidos, useReporte } from "../../Contabilidad/Reportes/comun/reporte.js";
import { VentanaFunciones } from "./CertificadoContratos/ventana_funciones.js";

const { computed, onMounted, reactive, ref, watch } = Vue;

const BASE = "presupuesto/herramientas/certificado-contratos-tercero";
const api = server(BASE);
const { hoy, maximo_funciones: MAXIMO_FUNCIONES, puede_escribir: PUEDE_ESCRIBIR } = page.screen;

const COLUMNAS = [
    { key: "etiqueta", label: "Contrato", nowrap: true, fit: true },
    { key: "tipo", label: "Tipo", width: "12rem" },
    { key: "objeto", label: "Objeto" },
    { key: "inicio", label: "Inicio", format: "date", align: "center", nowrap: true, fit: true },
    { key: "terminacion", label: "Terminación", format: "date", align: "center", nowrap: true, fit: true },
    { key: "valor", label: "Valor", format: "money", nowrap: true, fit: true },
    { key: "ejecucion", label: "Ejecución", align: "right", nowrap: true, fit: true, format: (valor) => (valor === undefined ? "" : `${formatNumber(valor, 2)} %`) },
    { key: "estado", label: "Estado", align: "center", nowrap: true, fit: true },
    { key: "funciones", label: "Funciones", align: "center", nowrap: true, fit: true },
];

mountScreen({
    components: { CampoTercero, VentanaFunciones },
    setup() {
        const filtros = reactive({
            documento: pedidos.get("documento") ?? "",
            fecha_inicial: pedidos.get("fecha_inicial") ?? `${hoy.slice(0, 4)}-01-01`,
            fecha_final: pedidos.get("fecha_final") ?? `${hoy.slice(0, 4)}-12-31`,
            fecha_expedicion: pedidos.get("fecha_expedicion") ?? hoy,
        });
        /** Va al PDF con los filtros. La firma, solo cuando nadie está en "Firmas pdf". */
        const firma = reactive({ firma_nombre: "", firma_cargo: "", con_funciones: "0" });
        const isConFunciones = computed({ get: () => firma.con_funciones === "1", set: (isOn) => { firma.con_funciones = bandera(isOn); } });
        /** El contrato al que se le escriben las funciones; null si la ventana está cerrada. */
        const editado = ref(null);
        /** "Revise…", o cuántos contratos saldrán sin las funciones que se pidieron. */
        function notaDe(lineas) {
            const sinFunciones = lineas.filter(({ funciones }) => !funciones.length).length;
            return isConFunciones.value && sinFunciones
                ? `${cuantos(sinFunciones, "contrato no tiene", "contratos no tienen")} funciones escritas y ${sinFunciones === 1 ? "saldrá" : "saldrán"} sin ellas en el certificado.`
                : "Revise los contratos y quién firma, y expida el certificado con Exportar PDF.";
        }
        const nombre = ref("");
        const { errores, revisar } = useObligatorios(filtros, { documento: "Escoja el tercero", fecha_inicial: "Escoja las dos fechas", fecha_final: "Escoja las dos fechas", fecha_expedicion: "Escoja la fecha" });
        const { generar: pedir, exportar, ...tabla } = useReporte(api, {
            base: `${page.url}/${BASE}`,
            ruta: "buscar",
            fijos: firma,
            leerFiltros: () => ({ ...filtros }),
            leer: ({ contratos, tercero, firmante, total }) => {
                nombre.value = tercero.nombre;
                return { lineas: contratos, totales: { objeto: "Total", valor: total }, tercero, firmante };
            },
            notas: {
                inicial: "Escoja el tercero y el periodo, y pulse Generar. Salen los contratos aprobados, sin sus adiciones.",
                generado: ({ lineas }) => (lineas.length ? notaDe(lineas) : "No hay contratos que certificar. Cambie el tercero o el periodo."),
            },
            formatos: ["pdf"],
            rutaDe: () => "pdf",
        });
        const { reporte } = tabla;

        /** El nombre es del documento que se consultó o se escogió, no del que se está escribiendo. */
        watch(() => filtros.documento, () => { nombre.value = ""; });

        function generar() {
            if (revisar()) {
                pedir();
            }
        }

        onMounted(() => {
            if (filtros.documento !== "") {
                generar();
            }
        });

        return {
            ...tabla, COLUMNAS, MAXIMO_FUNCIONES, PUEDE_ESCRIBIR, api, cuantos, editado, errores, isConFunciones, filtros, firma, generar, nombre,
            escoger: async ({ name }) => {
                // Después del watch del documento, que lo borra.
                await Vue.nextTick();
                nombre.value = name;
            },
            /** Quien escribe las funciones las quiere en el certificado. */
            alGuardar({ id, funciones }) {
                editado.value = null;
                isConFunciones.value ||= funciones.length > 0;
                reporte.value = { ...reporte.value, lineas: reporte.value.lineas.map((linea) => (linea.id === id ? { ...linea, funciones } : linea)) };
            },
            async expedir() {
                if (!reporte.value.lineas.length) {
                    alert({ title: "No hay contratos que certificar.", message: "Cambie el tercero o el periodo y pulse Generar.", tone: "warning" });
                    return;
                }
                const isIncompleta = !reporte.value.firmante && !(firma.firma_nombre.trim() && firma.firma_cargo.trim());
                if (isIncompleta && !(await confirm({ title: "Falta quién firma", message: "El nombre o el cargo de quien firma está vacío. Puede expedir el certificado así y completarlo a mano.", confirmText: "Expedir sin completar", cancelText: "Completar la firma" }))) {
                    return;
                }
                exportar("pdf");
            },
            titulo: computed(() => {
                if (reporte.value === null) {
                    return "Contratos";
                }
                const { lineas, tercero, filtros: { fecha_inicial: desde, fecha_final: hasta } } = reporte.value;
                return `${cuantos(lineas.length, "contrato", "contratos")} de ${tercero.nombre} (${tercero.identificacion}) ${dateRange(desde, hasta)}`;
            }),
            firmante: computed(() => (reporte.value?.firmante ? [{ label: "Firma", value: [reporte.value.firmante.nombre, reporte.value.firmante.cargo].filter(Boolean).join(" · ") }] : [])),
            pideFirma: computed(() => Boolean(reporte.value?.lineas.length) && !reporte.value.firmante),
            vacio: computed(() => (reporte.value ? "El tercero no tiene contratos aprobados en el periodo." : "Genere la consulta para ver los contratos.")),
        };
    },
    template: `
        <app-frame @action="expedir">
            <div class="ui-page">
                <ui-page-title title="Expedir Certificado de Contratos por Tercero" icon="contract" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="generar">
                    <ui-form-grid class="ui-span-full" columns="4">
                        <campo-tercero :api="api" v-model="filtros.documento" label="Tercero" required :hint="nombre" :error="errores.documento" @elegido="escoger" />
                        <period-field class="ui-span-2" v-model:from="filtros.fecha_inicial" v-model:to="filtros.fecha_final" required :error="errores.fecha_inicial || errores.fecha_final" />
                        <ui-date-input v-model="filtros.fecha_expedicion" label="Fecha de expedición" required :error="errores.fecha_expedicion" />
                    </ui-form-grid>
                    <template #more>
                        <ui-form-row><ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" /></ui-form-row>
                    </template>
                </ui-filters>
                <ui-panel v-if="pideFirma" title="Quién firma" description="Nadie está registrado para esa fecha en Administración › Firmas pdf. Escriba quién firma este certificado.">
                    <ui-form-grid :columns="2">
                        <ui-input v-model="firma.firma_nombre" label="Nombre" maxlength="200" autocomplete="off" />
                        <ui-input v-model="firma.firma_cargo" label="Cargo" maxlength="200" autocomplete="off" />
                    </ui-form-grid>
                </ui-panel>
                <div class="ui-page__results">
                    <h2 class="ui-page__title">{{ titulo }}</h2>
                    <ui-switch v-if="reporte?.lineas.length" v-model="isConFunciones" label="Incluir las funciones en el certificado" />
                    <ui-summary v-if="firmante.length" :items="firmante" />
                </div>
                <ui-table fill caption="Contratos del tercero" :columns="COLUMNAS" :rows="visibles" :totals="reporte?.totales" :openable="false" :empty="vacio" @end="mostrarMas">
                    <template #cell-estado="{ row }"><ui-status :tone="row.finalizado ? 'success' : 'warning'" :label="row.estado" /></template>
                    <template #cell-funciones="{ row }">
                        <ui-button v-if="PUEDE_ESCRIBIR" size="sm" :icon="row.funciones.length ? 'edit' : 'add'" :label="row.funciones.length ? cuantos(row.funciones.length, 'función', 'funciones') : 'Agregar'" :title="'Funciones del contrato ' + row.etiqueta" @click="editado = row" />
                        <template v-else>{{ row.funciones.length || "" }}</template>
                    </template>
                </ui-table>
                <ventana-funciones :api="api" :contrato="editado" :maximo="MAXIMO_FUNCIONES" @cerrar="editado = null" @guardadas="alGuardar" />
            </div>
        </app-frame>`,
});
