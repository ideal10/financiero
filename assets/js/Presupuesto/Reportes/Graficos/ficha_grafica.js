import { Grafica } from "../Ejecuciones/graficas/grafica.js";

/**
 * Una gráfica del tablero con su título, qué responde y un botón para ver los
 * mismos datos en una tabla, con los valores completos. `config` es lo que
 * devuelven las funciones de configuraciones.js.
 */
export const FichaGrafica = {
    components: { Grafica },
    props: {
        titulo: { type: String, required: true },
        ayuda: { type: String, default: "" },
        config: { type: Object, required: true },
        ancha: { type: Boolean, default: false },
    },
    data() {
        return { blnTabla: false };
    },
    computed: {
        vacia() {
            return !this.config.tabla.filas.length;
        },
        /** "15 de 42", cuando la gráfica no las trae todas. */
        recorte() {
            return this.config.total > this.config.visibles ? `Se ven ${this.config.visibles} de ${this.config.total}; la tabla trae el resto.` : "";
        },
    },
    template: `
        <figure class="tablero-ppto__ficha" :class="{ 'ejecucion-dependencia__ancha': ancha }">
            <figcaption>
                <span>{{ titulo }}</span>
                <button v-if="!vacia" type="button" class="btn btn-secondary btn-sm" :aria-pressed="blnTabla" @click="blnTabla = !blnTabla">{{ blnTabla ? 'Ver gráfica' : 'Ver tabla' }}</button>
            </figcaption>
            <p v-if="ayuda || recorte" class="celda-secundaria">{{ ayuda }} {{ blnTabla ? '' : recorte }}</p>
            <slot></slot>
            <div v-if="vacia" class="panel-formulario__vacio"><strong>Sin datos</strong><span>No hay valores con estos filtros.</span></div>
            <div v-else-if="blnTabla" class="tablero-ppto__tabla">
                <table class="table fw-normal">
                    <thead><tr><th v-for="(columna, i) in config.tabla.columnas" :key="i">{{ columna }}</th></tr></thead>
                    <tbody>
                        <tr v-for="(fila, i) in config.tabla.filas" :key="i">
                            <td v-for="(valor, j) in fila" :key="j" :class="{ 'text-right text-nowrap': /^(-?\\$|-?[\\d.,]+ %$)/.test(valor) }">{{ valor }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <!-- Si cambia el alto se crea otra: la misma se dibujaría con el alto anterior. -->
            <grafica v-else :key="config.alto" :config="config" :alto="config.alto"></grafica>
        </figure>`,
};
