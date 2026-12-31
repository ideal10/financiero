/**
 * <cadena-contrato :nodos="[{id, columna, titulo, nota, valor}]" :uniones="[[de, a]]">:
 * de dónde sale el dinero del contrato y a dónde llega. Un clic en un documento
 * deja solo su cadena; otro la vuelve a mostrar toda. Si hay varios contratos
 * (el principal y sus adiciones), las líneas de cada uno van de un color.
 */
import { NEUTRO, colorDeUnion, coloresDeContratos, seguir } from "./colores_cadena.js";
import { pesos, recortar } from "./contratos.js";

const { computed, ref } = Vue;

const COLUMNAS = ["Proyecto", "Contrato", "RP", "Obligación", "Egreso"];
const ANCHO = 196;
const ALTO = 58;
const ENTRE = 40;
const FILA = 68;
const TECHO = 28;

export const CadenaContrato = {
    props: { nodos: { type: Array, required: true }, uniones: { type: Array, required: true } },
    setup(props) {
        const elegido = ref("");
        const visibles = computed(() => {
            if (!elegido.value) {
                return props.nodos;
            }
            const suyos = new Set([...seguir(elegido.value, props.uniones, 0), ...seguir(elegido.value, props.uniones, 1)]);
            return props.nodos.filter(({ id }) => suyos.has(id));
        });
        const columnas = computed(() => COLUMNAS.filter((columna) => props.nodos.some((nodo) => nodo.columna === columna)));
        const cajas = computed(() => {
            const filas = {};
            return visibles.value.map((nodo) => {
                const fila = filas[nodo.columna] ?? 0;
                filas[nodo.columna] = fila + 1;
                return { ...nodo, x: columnas.value.indexOf(nodo.columna) * (ANCHO + ENTRE) + 1, y: TECHO + fila * FILA };
            });
        });
        // De todos, no de los visibles: al dejar una sola cadena, conserva su color.
        const colores = computed(() => coloresDeContratos(props.nodos));
        const porId = computed(() => new Map(cajas.value.map((caja) => [caja.id, caja])));

        return {
            NEUTRO, ANCHO, ALTO, elegido, columnas, cajas, colores, recortar, pesos,
            ancho: computed(() => columnas.value.length * (ANCHO + ENTRE) - ENTRE + 2),
            alto: computed(() => Math.max(...cajas.value.map(({ y }) => y)) + ALTO + 4),
            titulos: computed(() => columnas.value.map((columna, indice) => ({ columna, x: indice * (ANCHO + ENTRE) + 1, cuantos: cajas.value.filter((caja) => caja.columna === columna).length }))),
            descripcion: computed(() => "De dónde sale el dinero y a dónde llega. Haga clic en un documento para ver solo su cadena." + (colores.value.size ? " Cada contrato o adición lleva su color; en gris, lo que comparten." : "")),
            lineas: computed(() => props.uniones.filter(([de, a]) => porId.value.has(de) && porId.value.has(a)).map(([de, a]) => {
                const [desde, hasta] = [porId.value.get(de), porId.value.get(a)];
                const [x1, y1, x2, y2] = [desde.x + ANCHO, desde.y + ALTO / 2, hasta.x, hasta.y + ALTO / 2];
                return { id: `${de}>${a}`, color: colorDeUnion([de, a], props.uniones, colores.value), d: `M${x1} ${y1} C${x1 + ENTRE / 2} ${y1} ${x2 - ENTRE / 2} ${y2} ${x2} ${y2}` };
            })),
            escoger: (id) => { elegido.value = elegido.value === id ? "" : id; },
        };
    },
    template: `
        <ui-panel title="La cadena del contrato" icon="money" :description="descripcion">
            <template v-if="elegido" #actions><ui-button size="sm" variant="ghost" icon="close" @click="elegido = ''">Ver toda la cadena</ui-button></template>
            <svg :viewBox="'0 0 ' + ancho + ' ' + alto" width="100%" role="group" aria-label="Diagrama de los documentos del contrato" font-size="12" fill="var(--ui-text)">
                <text v-for="titulo in titulos" :key="titulo.columna" :x="titulo.x" y="14" font-weight="600" fill="var(--ui-muted)">{{ titulo.columna }} ({{ titulo.cuantos }})</text>
                <path v-for="linea in lineas" :key="linea.id" :d="linea.d" fill="none" :stroke="linea.color" :stroke-width="linea.color === NEUTRO ? 1.5 : 2" />
                <g v-for="caja in cajas" :key="caja.id" :transform="'translate(' + caja.x + ' ' + caja.y + ')'" cursor="pointer" role="button" tabindex="0" :aria-pressed="caja.id === elegido" @click="escoger(caja.id)" @keydown.enter.prevent="escoger(caja.id)">
                    <title>{{ caja.titulo }} · {{ caja.nota }} · {{ pesos(caja.valor) }}</title>
                    <rect :width="ANCHO" :height="ALTO" rx="6" fill="var(--ui-surface)" :stroke="caja.id === elegido ? '#257de0' : 'var(--ui-line)'" :stroke-width="caja.id === elegido ? 2 : 1" />
                    <rect v-if="colores.has(caja.id)" y="8" width="4" :height="ALTO - 16" rx="2" :fill="colores.get(caja.id)" />
                    <text x="10" y="17" font-weight="600">{{ recortar(caja.titulo, 26) }}</text>
                    <text x="10" y="33" font-size="11" fill="var(--ui-muted)">{{ recortar(caja.nota, 30) }}</text>
                    <text x="10" y="50">{{ pesos(caja.valor) }}</text>
                </g>
            </svg>
        </ui-panel>`,
};
