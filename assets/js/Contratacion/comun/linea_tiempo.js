/**
 * <linea-tiempo :hechos :etapas :hoy :inicio :terminacion v-model="posicion">: la
 * vida del contrato, un carril por etapa y un punto por hecho. "Reproducir" los
 * va sumando en orden. El detalle del punto escogido sale debajo.
 */
import { formatMoney } from "../../stylebook/index.js";
import { fecha } from "./contratos.js";

const { computed, onBeforeUnmount, ref } = Vue;

const ANCHO = 1100;
const MARGEN = 110;
const CARRIL = 44;
const TECHO = 26;
const DIA = 86400000;
/** Lo que dura la reproducción completa y lo mínimo entre dos hechos, en milisegundos. */
const DURACION = 12000;
const PASO = 80;

const momento = (texto) => new Date(`${texto}T00:00:00`).getTime();
const MESES = ["ene", "feb", "mar", "abr", "may", "jun", "jul", "ago", "sep", "oct", "nov", "dic"];

export const LineaTiempo = {
    props: {
        hechos: { type: Array, required: true },
        etapas: { type: Object, required: true },
        hoy: { type: String, required: true },
        inicio: { type: String, default: "" },
        terminacion: { type: String, default: "" },
        /** La posición del hecho escogido, -1 sin ninguno. */
        modelValue: { type: Number, default: -1 },
    },
    emits: ["update:modelValue"],
    setup(props, { emit }) {
        const isReproduciendo = ref(false);
        let reloj = null;
        const parar = () => {
            clearInterval(reloj);
            isReproduciendo.value = false;
        };
        function reproducir() {
            if (isReproduciendo.value) {
                parar();
                return;
            }
            isReproduciendo.value = true;
            let posicion = 0;
            emit("update:modelValue", 0);
            reloj = setInterval(() => {
                if (++posicion >= props.hechos.length) {
                    parar();
                } else {
                    emit("update:modelValue", posicion);
                }
            }, Math.max(PASO, DURACION / props.hechos.length));
        }
        onBeforeUnmount(parar);

        const carriles = computed(() => Object.entries(props.etapas).filter(([clave]) => props.hechos.some(({ etapa }) => etapa === clave)).map(([clave, nombre], indice) => ({ clave, nombre, y: TECHO + CARRIL * indice + CARRIL / 2 })));
        const limites = computed(() => {
            const fechas = [...props.hechos.map((hecho) => momento(hecho.fecha)), ...[props.inicio, props.terminacion].filter(Boolean).map(momento)];
            const [desde, hasta] = [Math.min(...fechas), Math.max(...fechas)];
            const aire = Math.max(DIA * 3, (hasta - desde) * 0.02);
            return [desde - aire, hasta + aire];
        });
        const x = (valor) => MARGEN + (valor - limites.value[0]) / (limites.value[1] - limites.value[0]) * (ANCHO - MARGEN - 14);
        const escoger = (posicion) => {
            parar();
            emit("update:modelValue", posicion === props.modelValue ? -1 : posicion);
        };

        return {
            ANCHO, TECHO, MARGEN, isReproduciendo, reproducir, carriles, escoger, fecha,
            alto: computed(() => TECHO + CARRIL * carriles.value.length + 8),
            puntos: computed(() => {
                const veces = new Map();
                return props.hechos.map((hecho, posicion) => {
                    // Los del mismo día en el mismo carril se corren un poco para que no se tapen.
                    const lugar = `${hecho.etapa}|${hecho.fecha}`;
                    const repetido = veces.get(lugar) ?? 0;
                    veces.set(lugar, repetido + 1);
                    return { ...hecho, posicion, x: x(momento(hecho.fecha)) + (repetido % 5) * 5, y: carriles.value.find(({ clave }) => clave === hecho.etapa).y - Math.min(12, Math.floor(repetido / 5) * 6) };
                });
            }),
            meses: computed(() => {
                const [desde, hasta] = limites.value;
                const lista = [];
                for (let dia = new Date(new Date(desde).getFullYear(), new Date(desde).getMonth() + 1, 1); dia.getTime() < hasta; dia = new Date(dia.getFullYear(), dia.getMonth() + 1, 1)) {
                    lista.push({ x: x(dia.getTime()), texto: `${MESES[dia.getMonth()]} ${String(dia.getFullYear()).slice(2)}` });
                }
                const salto = Math.ceil(lista.length / 14);
                return lista.filter((_mes, indice) => indice % salto === 0);
            }),
            plazo: computed(() => {
                const carril = carriles.value.find(({ clave }) => clave === "ejecucion");
                return carril && props.inicio && props.terminacion && props.inicio <= props.terminacion ? { x: x(momento(props.inicio)), ancho: Math.max(2, x(momento(props.terminacion)) - x(momento(props.inicio))), y: carril.y } : null;
            }),
            lineaHoy: computed(() => (momento(props.hoy) > limites.value[0] && momento(props.hoy) < limites.value[1] ? x(momento(props.hoy)) : null)),
            elegido: computed(() => props.hechos[props.modelValue] ?? null),
            aviso: (hecho) => [`${fecha(hecho.fecha)} · ${hecho.titulo}`, hecho.valor === null ? "" : formatMoney(hecho.valor)].filter(Boolean).join("\n"),
            ficha: computed(() => {
                const hecho = props.hechos[props.modelValue];
                return hecho ? [{ label: "Fecha", value: hecho.fecha, format: "date" }, { label: "Etapa", value: props.etapas[hecho.etapa] }, ...(hecho.valor === null ? [] : [{ label: "Valor", value: hecho.valor, format: "money" }]), { label: "Detalle", value: hecho.detalle, wide: true }] : [];
            }),
        };
    },
    template: `
        <ui-panel title="Línea de tiempo" icon="history" :description="'La barra gris es el plazo del contrato' + (lineaHoy === null ? '.' : '; la línea punteada, hoy.')">
            <template #actions><ui-button size="sm" variant="ghost" :icon="isReproduciendo ? 'close' : 'arrow-right'" @click="reproducir">{{ isReproduciendo ? 'Parar' : 'Reproducir' }}</ui-button></template>
            <svg :viewBox="'0 0 ' + ANCHO + ' ' + alto" width="100%" role="group" aria-label="Línea de tiempo. Los mismos hechos están en la tabla." font-size="12" fill="var(--ui-muted)">
                <g v-for="mes in meses" :key="mes.x"><line :x1="mes.x" :x2="mes.x" :y1="TECHO - 6" :y2="alto - 6" stroke="var(--ui-line-soft)" /><text :x="mes.x" y="12" text-anchor="middle" font-size="11">{{ mes.texto }}</text></g>
                <g v-for="carril in carriles" :key="carril.clave"><line :x1="MARGEN - 8" :x2="ANCHO" :y1="carril.y" :y2="carril.y" stroke="var(--ui-line)" /><text x="0" :y="carril.y + 4" font-weight="600">{{ carril.nombre }}</text></g>
                <rect v-if="plazo" :x="plazo.x" :y="plazo.y - 5" :width="plazo.ancho" height="10" rx="5" fill="#cbd5e1" />
                <line v-if="lineaHoy !== null" :x1="lineaHoy" :x2="lineaHoy" :y1="TECHO - 6" :y2="alto - 6" stroke="var(--ui-muted)" stroke-dasharray="3 3" />
                <template v-for="punto in puntos" :key="punto.posicion">
                    <circle v-if="!isReproduciendo || punto.posicion <= modelValue" :cx="punto.x" :cy="punto.y" :r="punto.posicion === modelValue ? 9 : 6" :fill="punto.previsto ? 'var(--ui-surface)' : '#257de0'" :stroke="punto.previsto ? '#257de0' : 'var(--ui-surface)'" stroke-width="2" cursor="pointer" role="button" tabindex="0" :aria-label="aviso(punto)" @click="escoger(punto.posicion)" @keydown.enter.prevent="escoger(punto.posicion)"><title>{{ aviso(punto) }}</title></circle>
                </template>
            </svg>
            <template v-if="elegido" #footer>
                <div>
                    <strong>{{ elegido.titulo }}{{ elegido.previsto ? ' (previsto)' : '' }}</strong>
                    <ui-details :items="ficha" />
                    <a v-if="elegido.enlace" class="ui-link" :href="elegido.enlace.url" target="_blank">{{ elegido.enlace.texto }}</a>
                    <a v-if="elegido.archivo" class="ui-link" :href="elegido.archivo" target="_blank">Abrir el PDF</a>
                </div>
            </template>
        </ui-panel>`,
};
