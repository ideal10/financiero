/** Contratación > Tablero: las gráficas de los contratos. Un clic en una barra filtra las demás (docs/es/contratacion/seguimiento.md). */
import { alert, mountScreen, page, server } from "../../stylebook/index.js";
import { abrirContrato, fecha, opcionesDe, pesos, pesosCortos, porciento, recortar, situacionDe } from "../comun/contratos.js";
import { GraficaBarras, GraficaPuntos } from "../comun/graficas.js";
import { DIMENSIONES, cifras, contar, filtrar, porCantidad, porMes, porValor } from "./agrupar.js";

const { computed, reactive, ref } = Vue;
const { situaciones, clases, vigencia, expedientes } = page.screen;

const NOMBRES = { situacion: "Situación", tipo: "Tipo", modalidad: "Modalidad", dependencia: "Dependencia", supervisor: "Supervisor", contratista: "Contratista", mes: "Mes del registro", vence: "Vence en", alerta: "Alerta", sector: "Sector" };
const SITUACIONES = Object.fromEntries(Object.entries(situaciones).map(([clave, { label }]) => [clave, label]));
/** Los que no han terminado: solo de ellos importa cuándo vencen y si van atrasados. */
const ACTIVOS = ["sin_iniciar", "en_ejecucion", "por_vencer", "suspendido"];
const TODAS = "todas";

const COLUMNAS = [
    { key: "numero", label: "Contrato", align: "center", nowrap: true, fit: true, sortable: true },
    { key: "contratista", label: "Contratista", sortable: true },
    { key: "objeto", label: "Objeto", width: "26rem", format: (objeto) => recortar(objeto, 130) },
    { key: "terminacion", label: "Terminación", format: "date", align: "center", fit: true, sortable: true },
    { key: "situacion", label: "Situación", align: "center", nowrap: true, fit: true },
    { key: "total", label: "Valor total", format: "money", sortable: true },
    { key: "obligacion", label: "Ejecutado", format: "money", sortable: true },
];

mountScreen({
    components: { GraficaBarras, GraficaPuntos },
    setup() {
        const contratos = ref([]);
        const isCargando = ref(true);
        const elegida = ref(TODAS);
        const clase = ref("contratos");
        const filtros = reactive(Object.fromEntries(Object.keys(DIMENSIONES).map((dimension) => [dimension, ""])));

        server("contratacion/tablero").post("datos", {}, { quiet: true }).then((respuesta) => {
            isCargando.value = false;
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            contratos.value = respuesta.contratos;
            if (respuesta.contratos.some((contrato) => contrato.vigencia === vigencia)) {
                elegida.value = vigencia;
            }
        });

        const base = computed(() => contratos.value.filter((contrato) => (elegida.value === TODAS || contrato.vigencia === elegida.value) && (clase.value === "todos" || contrato.clase === clase.value)));
        const visibles = computed(() => filtrar(base.value, filtros));
        const para = (dimension) => filtrar(base.value, filtros, dimension);
        const resumen = computed(() => cifras(visibles.value));
        const parte = (valor) => (resumen.value.total ? `${porciento(Math.round(valor / resumen.value.total * 1000) / 10)} del valor` : "");

        return {
            isCargando, elegida, clase, filtros, visibles, resumen, parte, pesos, pesosCortos, fecha, situacionDe, COLUMNAS, expedientes, contar, NOMBRES,
            entero: (valor) => String(valor),
            clasesDe: opcionesDe(clases),
            vigencias: computed(() => [{ value: TODAS, label: "Todas" }, ...[...new Set(contratos.value.map((contrato) => contrato.vigencia))].sort().reverse().map((anio) => ({ value: anio, label: anio }))]),
            aplicados: computed(() => Object.entries(filtros).filter(([, clave]) => clave).map(([dimension, clave]) => ({ dimension, texto: `${NOMBRES[dimension]}: ${SITUACIONES[clave] ?? clave}` }))),
            limpiar: () => Object.keys(filtros).forEach((dimension) => { filtros[dimension] = ""; }),
            abrir: (id) => expedientes && abrirContrato(id),
            graficas: computed(() => ({
                dinero: [["Valor total", "total"], ["Comprometido", "compromiso"], ["Ejecutado", "obligacion"], ["Pagado", "pago"]].map(([nombre, campo]) => ({ clave: campo, nombre, valor: resumen.value[campo], nota: parte(resumen.value[campo]) })),
                situacion: porCantidad(para("situacion"), "situacion", SITUACIONES),
                mes: porMes(para("mes"), "mes", ({ total }) => total),
                vence: porMes(para("vence").filter(({ situacion }) => ACTIVOS.includes(situacion)), "vence", () => 1),
                alerta: porCantidad(para("alerta"), "alerta"),
                ...Object.fromEntries(["tipo", "modalidad", "dependencia", "supervisor", "contratista", "sector"].map((dimension) => [dimension, porValor(para(dimension), dimension)])),
                avance: visibles.value.filter(({ situacion, plazo, ejecutado }) => ACTIVOS.includes(situacion) && plazo !== null && ejecutado !== null).map(({ id, numero, contratista, plazo, ejecutado }) => ({
                    id, nombre: `${numero} · ${contratista}`, x: plazo, y: Math.min(100, ejecutado), nota: `Plazo ${porciento(plazo)} · ejecutado ${porciento(ejecutado)}`,
                })),
            })),
        };
    },
    template: `
        <app-frame>
            <div class="ui-page">
                <ui-page-title title="Tablero de contratación" icon="chart" />
                <ui-alert tone="warning" hint>Haga clic en una barra para filtrar todo el tablero por ella; otro clic la quita. Abajo quedan los contratos que cumplen.</ui-alert>
                <div class="ui-page__body">
                    <ui-panel>
                        <ui-form-row>
                            <ui-select v-model="elegida" label="Vigencia" :options="vigencias" />
                            <ui-segmented v-model="clase" class="ui-span-auto" label="Clase" :options="clasesDe" />
                            <ui-button v-if="aplicados.length" variant="secondary" icon="close" @click="limpiar">Quitar los filtros</ui-button>
                        </ui-form-row>
                        <ui-button-group v-if="aplicados.length"><ui-button v-for="filtro in aplicados" :key="filtro.dimension" size="sm" variant="secondary" icon="close" @click="filtros[filtro.dimension] = ''">{{ filtro.texto }}</ui-button></ui-button-group>
                    </ui-panel>
                    <ui-skeleton v-if="isCargando" height="24rem" />
                    <template v-else>
                        <div class="ui-stats">
                            <ui-stat label="Contratos" :value="resumen.cuantos" format="number" :decimals="0" />
                            <ui-stat label="Valor total" :value="resumen.total" format="money" />
                            <ui-stat label="Comprometido" :value="resumen.compromiso" format="money" :note="parte(resumen.compromiso)" />
                            <ui-stat label="Ejecutado" :value="resumen.obligacion" format="money" :note="parte(resumen.obligacion)" />
                            <ui-stat label="Pagado" :value="resumen.pago" format="money" :note="parte(resumen.pago)" />
                        </div>
                        <ui-panels>
                            <div class="ui-page__column">
                                <grafica-barras titulo="En qué van" descripcion="Contratos en cada situación" :datos="graficas.situacion" categoria="Situación" medida="Contratos" :formato="contar" :corto="entero" elegible :elegido="filtros.situacion" @elegir="filtros.situacion = $event" />
                                <grafica-barras titulo="Valor registrado cada mes" :datos="graficas.mes" vertical categoria="Mes" :formato="pesos" :corto="pesosCortos" elegible :elegido="filtros.mes" @elegir="filtros.mes = $event" />
                                <grafica-barras titulo="Valor por tipo de contrato" :datos="graficas.tipo" categoria="Tipo" :formato="pesos" :corto="pesosCortos" elegible :elegido="filtros.tipo" @elegir="filtros.tipo = $event" />
                                <grafica-barras titulo="Valor por dependencia" descripcion="La del primer rubro de su RP" :datos="graficas.dependencia" categoria="Dependencia" :formato="pesos" :corto="pesosCortos" elegible :elegido="filtros.dependencia" @elegir="filtros.dependencia = $event" />
                                <grafica-barras titulo="Valor por supervisor" :datos="graficas.supervisor" categoria="Supervisor" :formato="pesos" :corto="pesosCortos" elegible :elegido="filtros.supervisor" @elegir="filtros.supervisor = $event" />
                                <grafica-barras titulo="Qué conviene revisar" descripcion="Contratos con cada alerta" :datos="graficas.alerta" :maximo="16" categoria="Alerta" medida="Contratos" :formato="contar" :corto="entero" elegible :elegido="filtros.alerta" @elegir="filtros.alerta = $event" />
                            </div>
                            <div class="ui-page__column">
                                <grafica-barras titulo="Del valor al pago" :datos="graficas.dinero" categoria="Etapa" :formato="pesos" :corto="pesosCortos" />
                                <grafica-barras titulo="Cuándo vencen" descripcion="Los que no han terminado, por el mes de su terminación" :datos="graficas.vence" vertical categoria="Mes" medida="Contratos" :formato="contar" :corto="entero" elegible :elegido="filtros.vence" @elegir="filtros.vence = $event" />
                                <grafica-barras titulo="Valor por modalidad" :datos="graficas.modalidad" categoria="Modalidad" :formato="pesos" :corto="pesosCortos" elegible :elegido="filtros.modalidad" @elegir="filtros.modalidad = $event" />
                                <grafica-barras titulo="Plan de desarrollo" descripcion="Lo comprometido en cada sector" :datos="graficas.sector" categoria="Sector" medida="Comprometido" :formato="pesos" :corto="pesosCortos" elegible :elegido="filtros.sector" @elegir="filtros.sector = $event" />
                                <grafica-barras titulo="Valor por contratista" :datos="graficas.contratista" categoria="Contratista" :formato="pesos" :corto="pesosCortos" elegible :elegido="filtros.contratista" @elegir="filtros.contratista = $event" />
                                <grafica-puntos titulo="Plazo contra ejecución" descripcion="Los que no han terminado. Debajo de la línea, el plazo corre más rápido que la ejecución" eje-x="Plazo corrido" eje-y="Ejecutado" :puntos="graficas.avance" @abrir="abrir" />
                            </div>
                        </ui-panels>
                        <ui-panel title="Contratos" :count="visibles.length" flush>
                            <ui-table :columns="COLUMNAS" :rows="visibles" client-sort max-height="30rem" :openable="expedientes" open-text="Doble clic para ver su hoja de vida" empty="Ningún contrato cumple los filtros." @open="abrir($event.id)">
                                <template #cell-situacion="{ value }"><ui-status v-bind="situacionDe(value)" /></template>
                            </ui-table>
                        </ui-panel>
                    </template>
                </div>
            </div>
        </app-frame>`,
});
