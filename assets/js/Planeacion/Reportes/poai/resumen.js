/**
 * <resumen-poai>: el modo resumido, una franja por proyecto con su
 * clasificación y su subtotal, y debajo sus metas y fuentes. La franja ocupa
 * varias columnas y <ui-table> no las une: por eso la tabla se escribe aquí,
 * con las clases de la librería.
 */
import { formatMoney } from "../../../stylebook/index.js";

export const ResumenPoai = {
    props: {
        proyectos: { type: Array, required: true },
        total: { type: Number, required: true },
        vigencia: { type: String, default: "" },
        loading: { type: Boolean, default: false },
        empty: { type: String, default: "" },
    },
    methods: {
        formatMoney,
        clasificacion: ({ dependencia, linea, sector, programa }) => [dependencia, ...(linea ? [`Línea: ${linea}`] : []), `Sector: ${sector}`, `Programa: ${programa}`].join(" · "),
    },
    template: `
        <div class="ui-table-wrap ui-table-wrap--fill" tabindex="0" role="region" aria-label="POAI resumido">
            <table class="ui-table ui-table--striped" :class="{ 'ui-table--loading': loading && proyectos.length }" :aria-busy="loading ? 'true' : null">
                <thead class="ui-table__head">
                    <tr>
                        <th scope="col" class="ui-table__th">Meta</th>
                        <th scope="col" class="ui-table__th">Indicador de producto</th>
                        <th scope="col" class="ui-table__th ui-table__cell--center ui-table__cell--fit">Unidad</th>
                        <th scope="col" class="ui-table__th ui-table__cell--right ui-table__cell--fit">Línea base</th>
                        <th scope="col" class="ui-table__th ui-table__cell--right ui-table__cell--fit">Meta cuatrienio</th>
                        <th scope="col" class="ui-table__th ui-table__cell--right ui-table__cell--fit">Meta {{ vigencia }}</th>
                        <th scope="col" class="ui-table__th">Fuente</th>
                        <th scope="col" class="ui-table__th ui-table__cell--right ui-table__cell--fit">Valor</th>
                    </tr>
                </thead>
                <tbody class="ui-table__body">
                    <template v-for="proyecto in proyectos" :key="proyecto.id">
                        <tr class="ui-table__row ui-table__row--toned ui-tone-primary">
                            <td class="ui-table__td" colspan="7"><strong>{{ proyecto.bpin }} - {{ proyecto.objeto }}</strong><span class="ui-secondary">{{ clasificacion(proyecto) }}</span></td>
                            <td class="ui-table__td ui-table__cell--right ui-table__cell--money" title="Subtotal del proyecto"><strong>{{ formatMoney(proyecto.total) }}</strong></td>
                        </tr>
                        <tr v-for="(renglon, indice) in proyecto.renglones" :key="proyecto.id + '-' + indice" class="ui-table__row">
                            <td class="ui-table__td">{{ renglon.meta }}<span class="ui-secondary">{{ renglon.nombre_meta }}</span></td>
                            <td class="ui-table__td">{{ renglon.indicador }}<span class="ui-secondary">{{ renglon.nombre_indicador }}</span></td>
                            <td class="ui-table__td ui-table__cell--center">{{ renglon.unidad }}</td>
                            <td class="ui-table__td ui-table__cell--right ui-table__cell--money">{{ renglon.linea_base }}</td>
                            <td class="ui-table__td ui-table__cell--right ui-table__cell--money">{{ renglon.cuatrienio }}</td>
                            <td class="ui-table__td ui-table__cell--right ui-table__cell--money">{{ renglon.programado }}</td>
                            <td class="ui-table__td">{{ renglon.fuente }}<span class="ui-secondary">{{ renglon.nombre_fuente }} ({{ renglon.medio_pago }})</span></td>
                            <td class="ui-table__td ui-table__cell--right ui-table__cell--money">{{ formatMoney(renglon.valor) }}</td>
                        </tr>
                    </template>
                    <tr v-if="!proyectos.length" class="ui-table__row">
                        <td class="ui-table__td ui-table__cell--empty" colspan="8"><ui-spinner v-if="loading" /> {{ loading ? "Cargando…" : empty }}</td>
                    </tr>
                </tbody>
                <tfoot v-if="proyectos.length" class="ui-table__foot">
                    <tr>
                        <td class="ui-table__td ui-table__cell--right" colspan="7">Total</td>
                        <td class="ui-table__td ui-table__cell--right ui-table__cell--money">{{ formatMoney(total) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>`,
};
