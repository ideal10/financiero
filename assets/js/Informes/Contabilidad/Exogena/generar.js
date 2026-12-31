/** Información Exógena > Generar exógena: el informe de un formato en un año, y su Excel (docs/es/contabilidad/informacion-exogena.md). */
import { alert, mountScreen, page } from "../../../stylebook/index.js";
import { useObligatorios } from "../../../Contabilidad/Reportes/comun/obligatorios.js";
import { cuantos, opcionDe, pedidos, useReporte } from "../../../Contabilidad/Reportes/comun/reporte.js";
import { leerInforme, renglonesDe } from "./columnas_informe.js";
import { RUTA, apiDe } from "./comun/api.js";

const { computed, onMounted, reactive, ref } = Vue;

const api = apiDe("generar");

mountScreen({
    setup() {
        const formatos = ref([]);
        const filtros = reactive({ formato: pedidos.get("formato") ?? "", anio: pedidos.get("anio") ?? page.screen.anio });
        const { errores, revisar } = useObligatorios(filtros, { formato: "Escoja el formato", anio: "Escriba el año" });
        const { reporte, generar, ...informe } = useReporte(api, {
            base: `${page.url}/${RUTA}`,
            ruta: "generar",
            leerFiltros: () => ({ formato: filtros.formato, anio: filtros.anio.trim() }),
            leer: leerInforme,
            notas: {
                inicial: "Escoja el formato y el año. Solo aparecen los formatos configurados.",
                generado: () => "Una fila por tercero y concepto. El Excel lleva las mismas columnas.",
            },
            formatos: ["excel"],
            rutaDe: (formato) => formato,
        });

        function pedir() {
            if (revisar()) {
                generar();
            }
        }

        onMounted(async () => {
            const respuesta = await api.post("formatos");
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            formatos.value = respuesta.formatos.map(opcionDe);
            if (pedidos.has("formato")) {
                pedir();
            }
        });

        return {
            ...informe, reporte, errores, filtros, formatos, pedir, renglonesDe, titulo: page.screen.titulo,
            columnas: computed(() => reporte.value?.columnas ?? []),
            resumen: computed(() => {
                if (!reporte.value) {
                    return "Informe";
                }
                const { filtros: { formato, anio }, lineas } = reporte.value;
                return `Formato ${formato} · Año ${anio} · ${cuantos(lineas.length, "fila", "filas")}`;
            }),
            vacio: computed(() => (reporte.value ? "Ningún tercero tiene valores para este formato en el año." : "Genere el informe para ver los terceros.")),
        };
    },
    template: `
        <app-frame @action="exportar">
            <div class="ui-page">
                <ui-page-title :title="titulo" icon="document" />
                <ui-alert tone="warning" :hint="!isDesactualizado">{{ nota }}</ui-alert>
                <ui-filters :buttons="false" @search="pedir">
                    <ui-combobox v-model="filtros.formato" class="ui-span-3" label="Formato" required placeholder="Seleccione" :options="formatos" :error="errores.formato" />
                    <ui-input v-model="filtros.anio" label="Año" required inputmode="numeric" maxlength="4" autocomplete="off" :error="errores.anio" />
                    <ui-button type="submit" variant="primary" label="Generar" :loading="isGenerando" />
                </ui-filters>
                <div class="ui-page__results"><h2 class="ui-page__title">{{ resumen }}</h2></div>
                <ui-table fill :caption="titulo" :columns="columnas" :rows="visibles" :totals="reporte?.totales" :loading="isGenerando" :empty="vacio" @end="mostrarMas">
                    <template v-for="columna in columnas" :key="columna.key" #[\`head-\${columna.key}\`]><template v-for="(renglon, indice) in renglonesDe(columna.label)" :key="indice"><br v-if="indice">{{ renglon }}</template></template>
                </ui-table>
            </div>
        </app-frame>`,
});
