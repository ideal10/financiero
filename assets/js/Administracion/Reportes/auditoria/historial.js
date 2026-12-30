/**
 * <historial-auditoria>: lo que se hizo sobre un mismo registro. A la izquierda
 * la línea de tiempo y a la derecha lo que pasó en la operación elegida. Los
 * datos son de Modules\Administracion\Auditoria\HistorialRegistro.
 */
import { CambiosAuditoria, leerCambios } from "./cambios.js";
import { columnasDe, cuantos, esLargo, momento, operacion, valor } from "./comun.js";

const BAJAS = ["Anular", "Eliminar", "Reversar"];
const COLUMNAS = [{ key: "titulo", label: "Línea de tiempo" }];

export const HistorialAuditoria = {
    components: { CambiosAuditoria },
    props: { historial: { type: Object, required: true }, /** El id de la operación consultada, con la que empieza. */ inicial: { type: Number, required: true } },
    data() {
        return { COLUMNAS, elegida: this.inicial };
    },
    computed: {
        /** Las operaciones del registro, con el nombre y el resumen de cada una. Las ediciones se numeran solo si está la creación. */
        eventos() {
            const { eventos } = this.historial;
            const ediciones = eventos.filter((evento) => evento.accion === "Editar");
            const numerar = eventos[0].accion === "Crear" && ediciones.length > 1;
            return eventos.map((evento) => {
                const cambios = evento.cambios.comparacion && leerCambios(evento.cambios.comparacion);
                const nombre = operacion(evento.accion);
                return {
                    ...evento,
                    titulo: numerar && evento.accion === "Editar" ? `${nombre} ${ediciones.indexOf(evento) + 1}` : nombre,
                    leidos: cambios,
                    resumen: cambios ? (cambios.total ? cuantos(cambios.total, "cambio", "cambios") : "Sin cambios") : "",
                };
            });
        },
        evento() {
            return this.eventos.find((evento) => evento.id === this.elegida);
        },
        datos() {
            return this.evento.detalle.cabecera.map(([nombre, ...valores]) => {
                const texto = valores.join(" ");
                return { label: nombre, value: valor(nombre, texto), wide: esLargo(texto) };
            });
        },
        columnas() {
            return columnasDe(this.evento.detalle.columnas, this.evento.detalle.contenido);
        },
    },
    methods: {
        cuantos,
        momento,
        operacion,
        tonoDe: ({ accion }) => (BAJAS.includes(accion) ? "danger" : ""),
    },
    template: `
        <ui-alert v-for="aviso in historial.avisos" :key="aviso" tone="warning" :message="aviso" />

        <ui-form-grid columns="4">
            <ui-table clickable :striped="false" :columns="COLUMNAS" :rows="eventos" :row-tone="tonoDe" :current="elegida" max-height="62vh" caption="Línea de tiempo" @row-click="elegida = $event.id">
                <template #cell-titulo="{ row }">
                    <strong>{{ row.titulo }}</strong>
                    <span class="ui-secondary">{{ momento(row.fecha, ' · ') }}</span>
                    <span class="ui-secondary">{{ row.usuario || 'Usuario sin nombre' }}</span>
                    <span v-if="row.resumen" class="ui-secondary">{{ row.resumen }}</span>
                </template>
            </ui-table>

            <div class="ui-page__column ui-span-3">
                <header>
                    <h3 class="ui-page__title">{{ evento.titulo }}</h3>
                    {{ momento(evento.fecha) }} · {{ evento.usuario || 'Usuario sin nombre' }}<template v-if="evento.rol"> ({{ evento.rol }})</template><template v-if="evento.ip"> · IP {{ evento.ip }}</template>
                    <span v-if="evento.funcion !== eventos[0].funcion" class="ui-secondary">Registrada desde {{ evento.modulo }} › {{ evento.opcion }}, como “{{ evento.funcion }}”</span>
                    <span v-if="evento.cambios.anterior" class="ui-secondary">Comparado con la operación anterior: {{ operacion(evento.cambios.anterior.accion) }} del {{ momento(evento.cambios.anterior.fecha) }}</span>
                </header>

                <cambios-auditoria v-if="evento.leidos" :key="evento.id" :cambios="evento.leidos" />
                <template v-else>
                    <ui-alert v-if="evento.cambios.motivo && evento.con_detalle" tone="warning" :message="evento.cambios.motivo" />
                    <ui-panel v-if="datos.length || evento.detalle.contenido.length" :title="evento.accion === 'Crear' ? 'Información inicial' : 'Información guardada'">
                        <ui-details :items="datos" />
                        <ui-table v-if="evento.detalle.contenido.length" :columns="columnas" :rows="evento.detalle.contenido" caption="Detalles" />
                    </ui-panel>
                    <ui-empty v-else title="Sin más información" text="De esta operación, Auditoría solo guardó quién la hizo y cuándo." />
                </template>
            </div>
        </ui-form-grid>

        <ui-panel v-if="historial.sin_confirmar.length" title="Sin confirmar" :count="historial.sin_confirmar.length" description="Tienen el mismo consecutivo, pero quedaron a nombre de otra función o módulo. No hay prueba de que sean de este registro.">
            <ul class="ui-list">
                <li v-for="otra in historial.sin_confirmar" :key="otra.id" class="ui-list__item"><div class="ui-list__link">{{ operacion(otra.accion) }} · {{ momento(otra.fecha) }} · {{ otra.usuario }} · {{ otra.modulo }} › {{ otra.opcion }}, como “{{ otra.funcion }}”</div></li>
            </ul>
        </ui-panel>`,
};
