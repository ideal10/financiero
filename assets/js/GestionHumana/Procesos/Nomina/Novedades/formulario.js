/** Las partes de unas vacaciones o una incapacidad: de quién y cuándo, y los días de cada mes. */
import { formatDate, formatMoney } from "../../../../stylebook/index.js";
import { BotonNorma } from "../../../../Parametrizacion/Nomina/comun/norma.js";
import { APORTES, CLASE, TEXTOS, TIPOS, diasEn, mesTexto } from "./novedad.js";

const props = {
    /** useNovedad(). */
    novedad: { type: Object, required: true },
    errores: { type: Object, default: () => ({}) },
    editable: { type: Boolean, default: false },
    /** Al crear se escoge el contrato. */
    nuevo: { type: Boolean, default: false },
};

const COLUMNAS_CONTRATO = [
    { key: "code", label: "Contrato", align: "center", fit: true },
    { key: "name", label: "Persona", secondary: "documento" },
    { key: "retiro", label: "Retiro", format: (retiro) => (retiro ? formatDate(retiro) : ""), align: "center", fit: true },
];

export const PanelNovedad = {
    components: { BotonNorma },
    props,
    data: () => ({ APORTES, CLASE, COLUMNAS_CONTRATO, TEXTOS, TIPOS }),
    computed: {
        fijos() {
            const { form } = this.novedad;
            return [
                { label: CLASE.etiquetaTipo, value: TIPOS.find(({ value }) => value === form.tipo)?.label },
                { label: "Desde", value: form.desde, format: "date" },
                { label: "Hasta", value: form.hasta, format: "date" },
                ...TEXTOS.map(({ campo, label }) => ({ label, value: form[campo] })),
                { label: "Aportes", value: APORTES.filter(({ campo }) => form[campo]).map(({ label }) => label).join(", ") || "Ninguno", wide: true },
            ];
        },
    },
    template: `
        <ui-panel :title="CLASE.titulo">
            <template #actions><boton-norma v-for="(norma, clave) in novedad.normas" :key="clave" :norma="norma" :etiqueta="norma.titulo" /></template>
            <ui-details v-if="!editable" :items="fijos" />
            <ui-form-grid v-else>
                <ui-lookup v-if="nuevo" v-model="novedad.form.contrato" class="ui-span-2" label="Contrato laboral" required title="Elegir el contrato" placeholder="Clic para buscar a la persona" search-placeholder="Nombre, documento o número del contrato" :columns="COLUMNAS_CONTRATO" :items="novedad.contratos" :error="errores.contrato" />
                <ui-select v-model="novedad.form.tipo" :label="CLASE.etiquetaTipo" required placeholder="Escoja una opción" :options="TIPOS" :disabled="novedad.isFijo" :error="errores.tipo" />
                <ui-date-input v-model="novedad.form.desde" label="Desde" required :error="errores.desde" />
                <ui-date-input v-model="novedad.form.hasta" label="Hasta" required :min="novedad.form.desde || undefined" hint="El último día, no el de regreso." :error="errores.hasta" />
                <ui-input v-for="{ campo, label } in TEXTOS" :key="campo" v-model="novedad.form[campo]" :label="label" maxlength="100" :error="errores[campo]" />
            </ui-form-grid>
        </ui-panel>
        <ui-panel v-if="editable" title="Aportes que se pagan por estos días">
            <ui-form-grid>
                <ui-checkbox v-for="{ campo, label } in APORTES" :key="campo" v-model="novedad.form[campo]" :label="label" :disabled="novedad.isFijo" />
            </ui-form-grid>
        </ui-panel>`,
};

export const PanelMeses = {
    props,
    data: () => ({ CLASE }),
    computed: {
        columnas() {
            return [
                { key: "periodo", label: "Mes" },
                ...(CLASE.esVacacion ? [] : [{ key: "porcentaje", label: "Se paga", align: "center", fit: true }]),
                { key: "dias", label: "Días de sueldo", align: "center", fit: true },
                { key: "valor_dia", label: "Valor del día", format: "money", nowrap: true, fit: true },
                { key: "valor", label: "Valor", format: "money", nowrap: true, fit: true },
                ...(this.nuevo ? [] : [{ key: "nomina", label: "En la nómina", align: "center", fit: true }]),
            ];
        },
        lineas() {
            return this.novedad.form.lineas;
        },
        totales() {
            return this.lineas.length ? {
                periodo: "Total",
                dias: this.lineas.reduce((suma, { dias }) => suma + Number(dias), 0),
                valor: this.lineas.reduce((suma, linea) => suma + this.valorDe(linea), 0),
            } : null;
        },
        vacia() {
            const { form, isCalculando, rechazo } = this.novedad;
            if (isCalculando) {
                return "Calculando…";
            }
            return rechazo?.msg ?? (form.tipo === "compensadas" ? "Las compensadas no quitan días de sueldo: la persona sigue trabajando." : "Escoja el contrato, el tipo y las fechas.");
        },
        descripcion() {
            return this.novedad.salario === null ? "" : `Con el salario de ${formatMoney(this.novedad.salario)}, el del cargo que tenía al empezar.`;
        },
    },
    methods: {
        formatMoney, mesTexto,
        valorDe: ({ dias, valor_dia }) => Number(dias) * (valor_dia ?? 0),
        nominaDe({ periodo }) {
            return this.novedad.nominas[periodo];
        },
        esEditable(linea) {
            return this.editable && !(this.novedad.isFijo && this.nominaDe(linea)?.tomado);
        },
        /** En qué va el mes: descontado, distinto o pendiente. */
        estadoDe(linea) {
            const nomina = this.nominaDe(linea);
            if (this.novedad.isInactiva) {
                return { tone: "neutral", label: "No se descuenta" };
            }
            if (this.novedad.isAjeno) {
                return { tone: "neutral", label: "Sin comparar" };
            }
            if (nomina?.liquidacion) {
                const dias = nomina.otros + diasEn(this.lineas, linea.periodo);
                return nomina.descontados === dias ? { tone: "success", label: "Descontado" } : { tone: "warning", label: `Descontó ${nomina.descontados} de ${dias}` };
            }
            return { tone: "neutral", label: "Pendiente" };
        },
        documentoDe(linea) {
            const nomina = this.nominaDe(linea);
            return nomina?.liquidacion ? `Liquidación ${nomina.liquidacion}` : nomina && `Preliquidación ${nomina.preliquidacion}`;
        },
    },
    template: `
        <ui-panel :title="CLASE.esVacacion ? 'Días de sueldo que se descuentan' : 'Lo que se paga cada mes'" :description="descripcion">
            <ui-alert v-for="aviso in novedad.avisos" :key="aviso" tone="warning">{{ aviso }}</ui-alert>
            <ui-alert v-if="novedad.pago" tone="info">{{ novedad.pago }}</ui-alert>
            <ui-alert v-if="errores.lineas" tone="danger">{{ errores.lineas }}</ui-alert>
            <ui-table caption="Días de cada mes" :columns="columnas" :rows="lineas" :totals="totales" :loading="novedad.isCalculando" bare :empty="vacia">
                <template #cell-periodo="{ row }">{{ mesTexto(row.periodo) }}</template>
                <template #cell-porcentaje="{ row }">{{ row.porcentaje }}%</template>
                <template #cell-dias="{ row }">
                    <ui-input v-if="esEditable(row)" v-model="row.dias" type="number" min="0" max="30" step="1" :aria-label="'Días de ' + mesTexto(row.periodo)" />
                    <template v-else>{{ row.dias }}</template>
                </template>
                <template #cell-valor_dia="{ row }">
                    <ui-money-input v-if="esEditable(row)" v-model="row.valor_dia" :aria-label="'Valor del día de ' + mesTexto(row.periodo)" />
                    <template v-else>{{ formatMoney(row.valor_dia) }}</template>
                </template>
                <template #cell-valor="{ row }">{{ formatMoney(valorDe(row)) }}</template>
                <template #cell-nomina="{ row }">
                    <ui-status :tone="estadoDe(row).tone" :label="estadoDe(row).label" />
                    <span v-if="documentoDe(row)" class="ui-secondary">{{ documentoDe(row) }}</span>
                </template>
            </ui-table>
        </ui-panel>`,
};
