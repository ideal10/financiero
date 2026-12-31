/** El nombre del concepto y las cuentas que mueve. */
import { formatDate } from "../../../stylebook/index.js";
import { quitarFila } from "../../Nomina/comun/filas.js";
import { CampoOpcion, textoEscogido } from "../../Nomina/comun/opciones.js";
import { propsFormulario } from "../../Nomina/comun/pantallas.js";
import { CampoCuenta, CuentaLeida } from "../comun/cuentas.js";
import { CONCEPTO, CREDITO, DEBITO, LADOS, conDestino, conPorcentaje, falta, isPresupuesto, lineaVacia, pideDestino } from "./concepto.js";

const tipoDe = (lado) => LADOS.find(({ value }) => value === lado)?.label ?? "Sin definir";

/** Van dos datos por celda: con uno por columna, la tabla no cabe y los tipos dejan de leerse. */
const COLUMNAS = [
    { key: "fecha", label: "Rige desde y tipo", nowrap: true, width: "16rem" },
    { key: "cuenta", label: conDestino ? "Cuenta y cuenta asociada" : "Cuenta" },
    { key: "centro", label: conDestino ? "Destino de compra y centro de costo" : "Centro de costo", width: "18rem" },
];

export const FormularioConcepto = {
    components: { CampoCuenta, CampoOpcion, CuentaLeida },
    props: propsFormulario,
    data: () => ({ COLUMNAS, CREDITO, DEBITO, LADOS, conDestino, conPorcentaje, isPresupuesto, api: CONCEPTO.api }),
    computed: {
        /** Las cuentas crédito de aquí, para asociarles los débitos. */
        creditos() {
            const cuentas = this.form.filas.filter(({ lado, cuenta }) => lado === CREDITO && cuenta).map(({ cuenta }) => [cuenta.code, { codigo: cuenta.code, nombre: cuenta.name }]);
            return [...new Map(cuentas).values()];
        },
    },
    methods: {
        formatDate, pideDestino, textoEscogido, tipoDe,
        error(fila, campo, mensaje) {
            return this.errores.filas && falta(fila, campo) ? mensaje : "";
        },
        agregar(lado) {
            this.form.filas.push(lineaVacia(this.form.filas, lado));
        },
        quitar(fila) {
            return quitarFila(this.form.filas, fila, "¿Quitar la cuenta?", fila.cuenta ? `${fila.cuenta.code} ${fila.cuenta.name}` : "");
        },
        /** En presupuesto, las cuentas que se ofrecen dependen del lado y del destino. */
        cambiar(fila, campo, valor) {
            fila[campo] = valor;
            if (isPresupuesto) {
                fila.cuenta = null;
            }
            if (campo === "lado" && valor === CREDITO) {
                Object.assign(fila, { destino: "", asociada: "" });
            }
        },
        /** Sin lado todavía, se propone el de la naturaleza de la cuenta. */
        escoger(fila, cuenta) {
            fila.cuenta = cuenta;
            if (cuenta && !fila.lado) {
                fila.lado = cuenta.type === "Credito" ? CREDITO : DEBITO;
            }
        },
    },
    template: `
        <ui-panel v-if="editable" title="El concepto">
            <ui-form-grid>
                <ui-input v-model="form.nombre" class="ui-span-2" label="Nombre" required maxlength="200" autocomplete="off" :error="errores.nombre" />
                <ui-input v-if="conPorcentaje" v-model="form.porcentaje" label="Porcentaje" required inputmode="numeric" maxlength="3" hint="Sin decimales" :error="errores.porcentaje" />
            </ui-form-grid>
        </ui-panel>
        <ui-panel title="Cuentas contables" :count="form.filas.length">
            <template v-if="editable" #actions>
                <template v-if="conDestino">
                    <ui-button size="sm" icon="add" @click="agregar(CREDITO)">Agregar crédito</ui-button>
                    <ui-button size="sm" icon="add" @click="agregar(DEBITO)">Agregar débito</ui-button>
                </template>
                <ui-button v-else size="sm" icon="add" @click="agregar('')">Agregar cuenta</ui-button>
            </template>
            <ui-table caption="Cuentas contables" :columns="COLUMNAS" :rows="form.filas" empty="Todavía no hay cuentas." :removable="editable" remove-text="Quitar la cuenta" @remove="quitar">
                <template #cell-fecha="{ row }">
                    <template v-if="editable">
                        <ui-date-input v-model="row.fecha" aria-label="Rige desde" :error="error(row, 'fecha', 'Escriba la fecha')" />
                        <ui-radio-group inline :model-value="row.lado" aria-label="Tipo" :options="LADOS" :error="error(row, 'lado', 'Escoja el tipo')" @update:model-value="cambiar(row, 'lado', $event)" />
                    </template>
                    <template v-else>{{ row.fecha ? formatDate(row.fecha) : 'Sin fecha' }}<span class="ui-secondary">{{ tipoDe(row.lado) }}</span></template>
                </template>
                <template #cell-cuenta="{ row }">
                    <template v-if="editable">
                        <campo-cuenta :model-value="row.cuenta" :api="api" :datos="{ lado: row.lado, destino: row.destino }" label="Cuenta" title="Cuentas contables auxiliares" :disabled="isPresupuesto && (!row.lado || (row.lado === DEBITO && !row.destino))" :error="error(row, 'cuenta', 'Escoja la cuenta')" @update:model-value="escoger(row, $event)" />
                        <campo-opcion v-if="conDestino && row.lado === DEBITO" v-model="row.asociada" :lista="creditos" aria-label="Cuenta asociada" placeholder="Cuenta asociada" :required="pideDestino(row)" :error="error(row, 'asociada', 'Escoja la cuenta asociada')" />
                    </template>
                    <template v-else>
                        <cuenta-leida :cuenta="row.cuenta" />
                        <span v-if="conDestino && row.lado === DEBITO" class="ui-secondary">Asociada: {{ textoEscogido(creditos, row.asociada) }}</span>
                    </template>
                </template>
                <template #cell-centro="{ row }">
                    <ui-form-grid v-if="editable" :columns="1">
                        <campo-opcion v-if="conDestino && row.lado === DEBITO" :model-value="row.destino" :lista="opciones.destinos" aria-label="Destino de compra" placeholder="Destino" :required="isPresupuesto" :error="error(row, 'destino', 'Escoja el destino')" @update:model-value="cambiar(row, 'destino', $event)" />
                        <campo-opcion v-model="row.centro" :lista="opciones.centros" aria-label="Centro de costo" placeholder="Centro de costo" required :error="error(row, 'centro', 'Escoja el centro')" />
                    </ui-form-grid>
                    <template v-else>
                        <template v-if="conDestino && row.lado === DEBITO">{{ textoEscogido(opciones.destinos, row.destino) }}<span class="ui-secondary">{{ textoEscogido(opciones.centros, row.centro) }}</span></template>
                        <template v-else>{{ textoEscogido(opciones.centros, row.centro) }}</template>
                    </template>
                </template>
            </ui-table>
            <ui-alert v-if="errores.filas" tone="danger">{{ errores.filas }}</ui-alert>
        </ui-panel>`,
};
