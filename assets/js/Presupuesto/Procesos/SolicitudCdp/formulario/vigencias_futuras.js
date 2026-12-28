/** <vigencias-futuras :formulario editable>: the agreement and the future years it commits (VigenciasFuturasSolicitud). */
import { formatMoney, round2 } from "../../../../stylebook/index.js";

const COLUMNAS = [
    { key: "year", label: "Vigencia", align: "center" },
    { key: "sector", label: "Sector" },
    { key: "source", label: "Fuente" },
    { key: "project", label: "Proyecto" },
    { key: "value", label: "Valor", format: "money" },
];
const vacia = () => ({ year: "", sector: "", project: "", source: "", value: null });

export const VigenciasFuturas = {
    props: { formulario: { type: Object, required: true }, editable: { type: Boolean, default: false } },
    data: () => ({ nueva: vacia(), error: "", isAbierto: false, COLUMNAS }),
    computed: {
        futuras() {
            return this.formulario.futuras;
        },
        isVisible() {
            return this.isAbierto || this.formulario.hayFuturas;
        },
        filas() {
            return this.futuras.lines.map((linea, indice) => ({ ...linea, indice }));
        },
        datos() {
            return [{ label: "Número del acuerdo", value: this.futuras.agreement_number }, { label: "Objeto del acuerdo", value: this.futuras.agreement_purpose, wide: true }];
        },
    },
    methods: {
        formatMoney,
        agregar() {
            const isCompleta = Object.values(this.nueva).every(Boolean) && this.nueva.value > 0;
            this.error = isCompleta ? "" : "Cada vigencia futura necesita vigencia, sector, proyecto, fuente y valor.";
            if (isCompleta) {
                this.futuras.lines.push({ ...this.nueva, value: round2(this.nueva.value) });
                this.nueva = vacia();
            }
        },
    },
    template: `
        <ui-panel v-if="editable || formulario.hayFuturas" :title="isVisible ? 'Vigencias futuras' : ''" :count="isVisible && !editable ? futuras.lines.length : null">
            <template v-if="isVisible && editable" #actions><ui-badge title="Total de las vigencias futuras" :label="formatMoney(formulario.totalFuturas)" /></template>
            <template v-if="isVisible">
                <template v-if="editable">
                    <ui-form-grid>
                        <ui-input v-model="futuras.agreement_number" label="Número del acuerdo" />
                        <ui-input v-model="futuras.agreement_purpose" class="ui-span-2" label="Objeto del acuerdo" />
                    </ui-form-grid>
                    <ui-step-title title="Agregar una vigencia" />
                    <ui-form-row>
                        <ui-input v-model="nueva.year" label="Vigencia" required inputmode="numeric" maxlength="4" placeholder="Año" />
                        <ui-input v-model="nueva.sector" label="Sector" required />
                        <ui-input v-model="nueva.source" label="Fuente" required />
                        <ui-input v-model="nueva.project" class="ui-span-2" label="Proyecto" required />
                        <ui-money-input v-model="nueva.value" label="Valor" required @keydown.enter.prevent="agregar" />
                        <ui-button variant="primary" icon="add" label="Agregar" @click="agregar" />
                    </ui-form-row>
                    <ui-alert v-if="error" tone="danger">{{ error }}</ui-alert>
                </template>
                <ui-details v-else :items="datos" />
                <ui-empty v-if="!filas.length" icon="none" title="Sin vigencias futuras" />
                <ui-table v-else :columns="COLUMNAS" :rows="filas" row-key="indice" :totals="{ project: 'Total', value: formulario.totalFuturas }"
                    :removable="editable" remove-text="Quitar la vigencia" @remove="futuras.lines.splice($event.indice, 1)" />
            </template>
            <ui-button v-if="!formulario.hayFuturas" block variant="ghost" :icon-end="isAbierto ? 'chevron-up' : 'chevron-down'" :label="isAbierto ? 'Ocultar' : '¿Un acuerdo compromete vigencias futuras?'" :aria-expanded="isAbierto ? 'true' : 'false'" @click="isAbierto = !isAbierto" />
        </ui-panel>`,
};
