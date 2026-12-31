/**
 * What the closings of Contabilidad > Procesos share: the fiscal year and
 * another filter, the steps in their order, and the balances of the last one.
 * Each screen says its steps; the server computes every voucher again on saving.
 */
import { alert, confirm, formatMoney, mountScreen, server, useRowBlocks, useToolbar } from "../../../stylebook/index.js";

const { computed, onMounted, reactive, ref, shallowRef } = Vue;

const COLUMNAS = [
    { key: "account", label: "Cuenta", nowrap: true, fit: true },
    { key: "account_name", label: "Nombre cuenta" },
    { key: "third_party", label: "Tercero", nowrap: true, fit: true },
    { key: "third_party_name", label: "Nombre tercero" },
    { key: "debits", label: "Débito", format: "money", fit: true },
    { key: "credits", label: "Crédito", format: "money", fit: true },
    { key: "balance", label: "Saldo", format: "money", fit: true },
];

const IMPORTES = COLUMNAS.filter(({ format }) => format === "money").map(({ key }) => key);

/** A title row has no amounts. */
const escribir = (columna, valor) => (IMPORTES.includes(columna) && valor !== undefined ? formatMoney(valor) : valor);

/** The filter of the closings by cost center. */
export const CENTRO_COSTO = {
    clave: "cc", label: "Centro de costo", falta: "Escoja el centro de costo",
    opciones: ({ centros }) => centros.map(({ code, name }) => ({ value: code, label: `${code} - ${name}` })),
};

/** The balances with their totals, as two of the closings answer them. */
const leerSaldos = ({ balances, totals }) => ({ filas: balances, cantidad: balances.length, totales: totals && { third_party_name: "Totales", ...totals } });

/**
 * @param {object} cierre
 * @param {string} cierre.titulo
 * @param {string} cierre.ruta  the path of its endpoints
 * @param {string} cierre.nota
 * @param {{clave: string, label: string, falta: string, opciones: (datos: object) => {value: string, label: string}[]}} cierre.filtro  the one besides the fiscal year
 * @param {object[]} cierre.pasos  {clave, label, ruta, titulo, puede: (hechos) => boolean, reinicia, confirma: ({vigencia, filtro}) => {title, message}}:
 *     `titulo` names its balances, `reinicia` undoes the steps after it and `confirma` is only for the ones that save
 * @param {string} [cierre.pasoGuardar]  the step of the Guardar button of the toolbar
 * @param {(respuesta: object) => {filas: object[], cantidad: number, totales?: object, resumen?: object[]}} [cierre.leer]
 */
export function montarCierre({ titulo, ruta, nota, filtro, pasos, pasoGuardar = "", leer = leerSaldos }) {
    const api = server(ruta);

    mountScreen({
        setup() {
            const vigencias = ref([]);
            const opciones = ref([]);
            const form = reactive({ vigencia: "", filtro: "" });
            const hechos = ref([]);
            /** The balances of the last step; null while there are none. */
            const resultado = shallowRef(null);
            const isRevisado = ref(false);
            const isOcupado = ref(false);
            const { visible: filas, showMore: mostrarMas } = useRowBlocks(() => resultado.value?.filas ?? []);

            const puede = (paso) => !isOcupado.value && (paso.puede?.(hechos.value) ?? true);
            const siguiente = computed(() => pasos.find((paso) => !hechos.value.includes(paso.clave) && (paso.puede?.(hechos.value) ?? true))?.clave);

            if (pasoGuardar) {
                const paso = pasos.find(({ clave }) => clave === pasoGuardar);
                useToolbar(() => ({ save: puede(paso) }));
            }

            /** What was generated belongs to the filters: with others it starts again. */
            function elegir(campo, valor) {
                form[campo] = valor;
                hechos.value = [];
                resultado.value = null;
            }

            async function dar(paso) {
                isRevisado.value = true;
                if (!puede(paso) || form.vigencia === "" || form.filtro === "") {
                    return;
                }
                const nombreFiltro = opciones.value.find(({ value }) => value === form.filtro).label;
                if (paso.confirma && !await confirm({ confirmText: "Guardar", ...paso.confirma({ vigencia: form.vigencia, filtro: nombreFiltro }) })) {
                    return;
                }
                isOcupado.value = true;
                const respuesta = await api.post(paso.ruta, { vigencia: form.vigencia, [filtro.clave]: form.filtro });
                isOcupado.value = false;
                if (!respuesta.status) {
                    alert({ title: paso.confirma ? "No se guardó" : "No se pudo calcular", message: respuesta.msg, tone: "warning" });
                    return;
                }
                resultado.value = { titulo: paso.titulo, ...leer(respuesta) };
                hechos.value = [...new Set([...(paso.reinicia ? [] : hechos.value), paso.clave])];
                if (respuesta.number !== null) {
                    alert({ title: `Comprobante ${respuesta.number} guardado`, message: respuesta.msg, tone: "success" });
                }
            }

            onMounted(async () => {
                const datos = await api.post("getDatos");
                if (!datos.status) {
                    alert({ title: datos.msg, tone: "danger" });
                    return;
                }
                vigencias.value = datos.vigencias.map(String);
                opciones.value = filtro.opciones(datos);
                if (vigencias.value.length === 0) {
                    alert({ title: "Su usuario no tiene una vigencia asignada.", tone: "warning" });
                }
            });

            return {
                COLUMNAS, escribir, titulo, nota, filtro, pasos, vigencias, opciones, form, resultado, isOcupado, filas, mostrarMas, puede, elegir, dar,
                generar: () => dar(pasos[0]),
                guardar: () => dar(pasos.find(({ clave }) => clave === pasoGuardar)),
                /** The step that follows is the solid one, and the ones done are checked. */
                aspecto: ({ clave }) => (hechos.value.includes(clave) ? { variant: "soft", icon: "check" } : { variant: clave === siguiente.value ? "primary" : "outline" }),
                errores: computed(() => (isRevisado.value ? { vigencia: form.vigencia === "" ? "Escoja la vigencia" : "", filtro: form.filtro === "" ? filtro.falta : "" } : {})),
                tituloResultado: computed(() => (resultado.value ? `${resultado.value.titulo}: ${resultado.value.cantidad} ${resultado.value.cantidad === 1 ? "fila" : "filas"}` : pasos[0].titulo)),
                vacio: computed(() => (resultado.value ? "No hay saldos con los filtros elegidos." : "Elija los filtros y pulse Generar.")),
            };
        },
        template: `
            <app-frame @action="guardar">
                <div class="ui-page">
                    <ui-page-title icon="lock" :title="titulo" />
                    <ui-alert tone="warning" hint>{{ nota }}</ui-alert>
                    <ui-filters :buttons="false" @search="generar">
                        <ui-select label="Vigencia de cierre" required placeholder="Seleccione" :disabled="isOcupado" :model-value="form.vigencia" :options="vigencias" :error="errores.vigencia" @update:model-value="elegir('vigencia', $event)" />
                        <ui-select :label="filtro.label" required placeholder="Seleccione" :disabled="isOcupado" :model-value="form.filtro" :options="opciones" :error="errores.filtro" @update:model-value="elegir('filtro', $event)" />
                        <ui-button-group class="ui-span-auto">
                            <ui-button v-for="paso in pasos" :key="paso.clave" v-bind="aspecto(paso)" :label="paso.label" :disabled="!puede(paso)" @click="dar(paso)" />
                        </ui-button-group>
                    </ui-filters>
                    <div class="ui-page__results">
                        <h2 class="ui-page__title">{{ tituloResultado }}</h2>
                        <ui-summary v-if="resultado?.resumen" :items="resultado.resumen" />
                    </div>
                    <ui-table fill :columns="COLUMNAS" :rows="filas" :totals="resultado?.totales" :empty="vacio" :caption="titulo" @end="mostrarMas">
                        <template v-for="{ key } in COLUMNAS" #[\`cell-\${key}\`]="{ row, value }"><strong v-if="row.isTitulo">{{ escribir(key, value) }}</strong><template v-else>{{ escribir(key, value) }}</template></template>
                    </ui-table>
                </div>
            </app-frame>`,
    });
}
