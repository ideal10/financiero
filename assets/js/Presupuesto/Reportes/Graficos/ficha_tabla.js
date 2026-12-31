import { pesos, unDecimal } from "./configuraciones.js";

const sinTildes = (texto) => String(texto).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const MOSTRAR = { pesos, porcentaje: unDecimal, numero: String, texto: String };

/**
 * Una tabla de análisis del tablero. Clic en un encabezado la ordena, y el
 * total es el de las filas que se ven con la búsqueda. Las columnas son las de
 * tablas.js: `valor(fila)` da el dato (null se muestra "—"), `tipo` cómo se
 * escribe y `total(filas)` lo que va en la última fila. Con `lista(fila)`, la
 * celda lleva varios documentos, uno por renglón: { texto, enlace, detalle }.
 */
export const FichaTabla = {
    props: {
        titulo: { type: String, required: true },
        ayuda: { type: String, default: "" },
        columnas: { type: Array, required: true },
        filas: { type: Array, required: true },
        /** Qué se puede buscar; vacío, no lleva buscador. */
        buscar: { type: String, default: "" },
        vacio: { type: String, default: "No hay valores con estos filtros." },
    },
    data() {
        return { strBuscar: "", intOrden: null, blnDescendente: true };
    },
    computed: {
        visibles() {
            const buscado = sinTildes(this.strBuscar.trim());
            const textos = this.columnas.filter((columna) => columna.tipo == "texto");
            const filas = buscado ? this.filas.filter((fila) => textos.some((columna) => sinTildes([columna.valor(fila), columna.detalle?.(fila)].join(" ")).includes(buscado))) : [...this.filas];
            if (this.intOrden === null) {
                return filas;
            }
            const { tipo, valor, orden = valor } = this.columnas[this.intOrden];
            const sentido = this.blnDescendente ? -1 : 1;
            return filas.sort((una, otra) => {
                const [a, b] = [orden(una), orden(otra)];
                // Lo que no tiene dato va siempre al final.
                if (a === null || b === null) {
                    return (a === null) - (b === null);
                }
                return sentido * (tipo == "texto" ? String(a).localeCompare(String(b), "es", { numeric: true }) : a - b);
            });
        },
        conTotal() {
            return this.visibles.length > 1 && this.columnas.some((columna) => columna.total);
        },
    },
    methods: {
        mostrar(columna, valor) {
            return valor === null || valor === "" ? "—" : MOSTRAR[columna.tipo](valor);
        },
        /** Primero de mayor a menor; en los textos, de la A a la Z. */
        ordenar(posicion) {
            if (this.intOrden === posicion) {
                this.blnDescendente = !this.blnDescendente;
                return;
            }
            this.intOrden = posicion;
            this.blnDescendente = this.columnas[posicion].tipo != "texto";
        },
        sentido(posicion) {
            return this.intOrden !== posicion ? "none" : this.blnDescendente ? "descending" : "ascending";
        },
    },
    template: `
        <figure class="tablero-ppto__ficha ejecucion-dependencia__ancha">
            <figcaption>
                <span>{{ titulo }}</span>
                <span class="panel-formulario__etiqueta">{{ visibles.length }} {{ visibles.length == 1 ? 'fila' : 'filas' }}</span>
            </figcaption>
            <p v-if="ayuda" class="celda-secundaria">{{ ayuda }}</p>
            <slot></slot>
            <div v-if="buscar && filas.length" class="form-control tablero-ppto__buscar">
                <input type="search" v-model="strBuscar" :placeholder="buscar" :aria-label="'Buscar en ' + titulo">
            </div>
            <div v-if="!visibles.length" class="panel-formulario__vacio"><strong>Sin datos</strong><span>{{ filas.length ? 'Nada coincide con la búsqueda.' : vacio }}</span></div>
            <div v-else class="tablero-ppto__tabla">
                <table class="table fw-normal">
                    <thead>
                        <tr>
                            <th v-for="(columna, i) in columnas" :key="i" :class="{ 'text-right': columna.tipo != 'texto' }" :aria-sort="sentido(i)" :title="columna.ayuda">
                                <button type="button" class="tablero-ppto__orden" @click="ordenar(i)">{{ columna.nombre }}<span v-if="intOrden === i" aria-hidden="true">{{ blnDescendente ? ' ▼' : ' ▲' }}</span></button>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(fila, i) in visibles" :key="i">
                            <td v-for="(columna, j) in columnas" :key="j" :class="{ 'text-right text-nowrap': columna.tipo != 'texto', 'tablero-ppto__negativo': columna.tipo != 'texto' && columna.valor(fila) < 0, 'tablero-ppto__objeto': columna.corta }" :title="columna.corta ? columna.valor(fila) : null">
                                <template v-if="columna.lista?.(fila).length">
                                    <span v-for="(uno, k) in columna.lista(fila)" :key="k" class="tablero-ppto__detalle text-nowrap">
                                        <a v-if="uno.enlace" :href="uno.enlace" target="_blank">{{ uno.texto }}</a><template v-else>{{ uno.texto }}</template>
                                        <span v-if="uno.detalle" class="celda-secundaria">{{ ' · ' + uno.detalle }}</span>
                                    </span>
                                </template>
                                <a v-else-if="columna.enlace?.(fila)" :href="columna.enlace(fila)" target="_blank">{{ mostrar(columna, columna.valor(fila)) }}</a>
                                <template v-else>{{ mostrar(columna, columna.valor(fila)) }}</template>
                                <span v-if="columna.detalle?.(fila)" class="celda-secundaria tablero-ppto__detalle">{{ columna.detalle(fila) }}</span>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot v-if="conTotal">
                        <tr>
                            <td v-for="(columna, i) in columnas" :key="i" :class="{ 'text-right text-nowrap': columna.tipo != 'texto', 'tablero-ppto__negativo': columna.total && columna.total(visibles) < 0 }">{{ i == 0 ? 'Total' : columna.total ? mostrar(columna, columna.total(visibles)) : '' }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </figure>`,
};
