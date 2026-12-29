/** <pestana-cuentas :form :editable :listo :empty>: the debit and credit accounts of each budget line, up to three pairs. */
import { matchesWords } from "../../../stylebook/index.js";
import { MAXIMO_CUENTAS, api, sinCuenta } from "./radicado.js";
import { TablaRubros } from "./tabla_rubros.js";

const COLUMNAS_CUENTA = [
    { key: "code", label: "Cuenta débito", fit: true },
    { key: "name", label: "Nombre" },
    { key: "credito", label: "Cuenta crédito", fit: true },
    { key: "centro", label: "Centro de costo", align: "center", fit: true },
];

export const PestanaCuentas = {
    components: { TablaRubros },
    props: {
        form: { type: Object, required: true },
        editable: { type: Boolean, default: false },
        listo: { type: Function, default: null },
        empty: { type: String, default: "" },
    },
    data: () => ({ MAXIMO_CUENTAS, COLUMNAS_CUENTA, COLUMNAS: [{ key: "cuentas", label: "Cuentas débito y crédito", width: "18rem" }] }),
    methods: {
        /** The debit accounts the budget line can post to with its destination. */
        buscadorDe: ({ cuenta, codigo_sector: sector, destino, seccion_presupuestal: seccion }) => async (texto) => {
            const { cuentas_debito: cuentas, msg } = await api.post("getDataCuentasDebito", { cuenta, sector, destino, seccion }, { quiet: true });
            if (!cuentas) {
                throw new Error(msg);
            }
            return cuentas.map((item) => ({ code: item.cuenta, name: item.nombre_cuenta, credito: item.asociado_a, centro: item.cc }))
                .filter(({ code, name }) => matchesWords(`${code} ${name}`, texto));
        },
        /** The credit account comes with the debit one. */
        elegir(par, cuenta) {
            Object.assign(par, { debito: cuenta, credito: cuenta?.credito ?? "" });
        },
        pista({ destino }, { debito, credito }) {
            if (!destino) {
                return "Escoja primero el destino de compra";
            }
            return debito && credito ? `Crédito ${credito}` : "";
        },
        agregar: ({ cuentas }) => cuentas.push(sinCuenta()),
        quitar: ({ cuentas }) => cuentas.pop(),
    },
    template: `
        <tabla-rubros :rubros="form.rubros" :columnas="COLUMNAS" :listo="listo" :empty="empty">
            <template #cell-cuentas="{ row }">
                <template v-for="(par, indice) in row.cuentas" :key="indice">
                    <ui-lookup v-if="editable" :label="row.cuentas.length > 1 ? 'Débito ' + (indice + 1) : 'Débito'" title="Cuentas contables débito" search-placeholder="Número o nombre de la cuenta" :columns="COLUMNAS_CUENTA" :search="buscadorDe(row)"
                        :disabled="!row.destino" :hint="pista(row, par)" :error="par.debito && !par.credito ? 'La cuenta no tiene cuenta crédito asociada' : ''" :model-value="par.debito" @update:model-value="elegir(par, $event)" />
                    <div v-else>{{ par.debito?.code || '—' }}<span class="ui-secondary">Crédito {{ par.credito || '—' }}</span></div>
                </template>
                <template v-if="editable && row.destino">
                    <ui-button v-if="row.cuentas.length < MAXIMO_CUENTAS" size="sm" variant="ghost" icon="add" label="Otra cuenta" title="Agregar otra pareja de cuentas" @click="agregar(row)" />
                    <ui-button v-if="row.cuentas.length > 1" size="sm" variant="ghost" icon="trash" label="Quitar" title="Quitar la última pareja de cuentas" @click="quitar(row)" />
                </template>
            </template>
        </tabla-rubros>`,
};
