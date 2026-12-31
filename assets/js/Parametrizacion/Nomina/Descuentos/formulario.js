/** A quién se le paga el descuento y en qué cuentas se registra. */
import { formatDate } from "../../../stylebook/index.js";
import { CampoTercero } from "../comun/campo_tercero.js";
import { quitarFila } from "../comun/filas.js";
import { BotonNorma } from "../comun/norma.js";
import { propsFormulario } from "../comun/pantallas.js";
import { CLASES, DESCUENTO, NATURALEZAS, creditosDe, cuentaVacia } from "./descuento.js";

const COLUMNAS = [
    { key: "fecha", label: "Desde", format: (fecha) => (fecha ? formatDate(fecha) : "Sin fecha"), nowrap: true, width: "12rem" },
    { key: "cuenta", label: "Cuenta contable" },
    { key: "naturaleza", label: "Tipo", format: (tipo) => NATURALEZAS.find(({ value }) => value === tipo)?.label, width: "9rem" },
];

const COLUMNAS_CUENTA = [{ key: "code", label: "Código", nowrap: true, fit: true }, { key: "name", label: "Nombre" }];

export const FormularioDescuento = {
    components: { BotonNorma, CampoTercero },
    props: propsFormulario,
    data: () => ({ CLASES, COLUMNAS, COLUMNAS_CUENTA, NATURALEZAS, api: DESCUENTO.api }),
    computed: {
        creditos() {
            return creditosDe(this.form.cuentas);
        },
        leidos() {
            const { clase, beneficiario } = this.form;
            return [
                { label: "Clase", value: CLASES.find(({ value }) => value === clase)?.label ?? "Sin definir" },
                { label: "Tercero al que se le paga", value: beneficiario ? `${beneficiario.code} ${beneficiario.name || "(no está en Terceros)"}` : "", wide: true },
            ];
        },
    },
    methods: {
        async buscarCuentas(texto) {
            const respuesta = await this.api.post("cuentas-contables", { buscar: texto }, { quiet: true });
            if (!respuesta.status) {
                throw new Error(respuesta.msg);
            }
            return { rows: respuesta.data, total: respuesta.total };
        },
        agregar() {
            this.form.cuentas.push(cuentaVacia());
        },
        quitar(linea) {
            return quitarFila(this.form.cuentas, linea, "¿Quitar la cuenta?", linea.cuenta ? `${linea.cuenta.code} ${linea.cuenta.name}` : "");
        },
    },
    template: `
        <ui-panel title="El descuento">
            <template #actions><boton-norma :norma="opciones.normas?.descuentos" /></template>
            <ui-form-grid v-if="editable">
                <ui-input v-model="form.nombre" class="ui-span-2" label="Nombre" required maxlength="200" autocomplete="off" placeholder="Ej. LIBRANZA BANCO POPULAR" :error="errores.nombre" />
                <ui-select v-model="form.clase" label="Clase" required placeholder="Seleccione" :options="CLASES" hint="Una libranza no puede dejar al empleado con menos de la mitad de su neto." :error="errores.clase" />
                <campo-tercero v-model="form.beneficiario" class="ui-span-full" :api="api" label="Tercero al que se le paga" required :disabled="fijo !== ''" :hint="fijo" :error="errores.beneficiario" />
            </ui-form-grid>
            <ui-details v-else :items="leidos" />
        </ui-panel>
        <ui-panel title="Cuentas contables">
            <template v-if="editable" #actions><ui-button size="sm" icon="add" @click="agregar">Agregar cuenta</ui-button></template>
            <ui-alert v-if="creditos > 1" tone="warning" hint>Hay {{ creditos }} cuentas crédito: la nómina usa la de fecha más antigua. Para que use otra, quite las anteriores.</ui-alert>
            <ui-table caption="Cuentas contables" :columns="COLUMNAS" :rows="form.cuentas" empty="Todavía no hay cuentas." :removable="editable" remove-text="Quitar la cuenta" @remove="quitar">
                <template v-if="editable" #cell-fecha="{ row }"><ui-date-input v-model="row.fecha" aria-label="Desde" /></template>
                <template #cell-cuenta="{ row }">
                    <ui-lookup v-if="editable" v-model="row.cuenta" label="Cuenta" title="Cuentas contables auxiliares" :columns="COLUMNAS_CUENTA" :search="buscarCuentas" search-placeholder="Código o nombre" :error="errores.cuentas && !row.cuenta ? 'Escoja la cuenta' : ''" />
                    <template v-else>{{ row.cuenta?.code }}<span class="ui-secondary">{{ row.cuenta?.name || 'No está en el plan de cuentas' }}</span></template>
                </template>
                <template v-if="editable" #cell-naturaleza="{ row }"><ui-select v-model="row.naturaleza" aria-label="Tipo" :options="NATURALEZAS" /></template>
            </ui-table>
            <ui-alert v-if="errores.cuentas" tone="danger">{{ errores.cuentas }}</ui-alert>
        </ui-panel>`,
};
