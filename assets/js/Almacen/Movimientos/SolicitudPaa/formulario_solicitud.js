/** <formulario-solicitud :datos :catalogos :faltantes>: what a certificate or a modification asks for; its codes go apart, in <codigos-solicitud>. */
import { formatMoney } from "../../../stylebook/index.js";
import { FormularioPaa } from "../PlanAdquisiciones/formulario_paa.js";
import { errorDe } from "../PlanAdquisiciones/paa.js";
import { SaldoPaa } from "./saldo_paa.js";
import { CERTIFICADO } from "./solicitud.js";

export const FormularioSolicitud = {
    components: { FormularioPaa, SaldoPaa },
    props: {
        /** The `datos` of useSolicitud(), with an entry chosen; the fields write in it. */
        datos: { type: Object, required: true },
        catalogos: { type: Object, required: true },
        faltantes: { type: Object, default: () => ({}) },
    },
    computed: {
        isCertificado() {
            return this.datos.tipo === CERTIFICADO;
        },
        minimo() {
            return formatMoney(this.datos.saldo.minimum);
        },
    },
    methods: {
        error(campo) {
            return errorDe(this.faltantes, campo);
        },
    },
    template: `
        <ui-panel v-if="isCertificado" title="Datos del certificado">
            <saldo-paa :saldo="datos.saldo" :valor="datos.certificado.value ?? 0" />
            <ui-form-grid :columns="2">
                <ui-date-input v-model="datos.certificado.date" label="Fecha del certificado" required :min="datos.paa.year + '-01-01'" :max="datos.paa.year + '-12-31'" :error="error('date')" />
                <ui-money-input v-model="datos.certificado.value" label="Valor a certificar" required :error="error('value')" />
                <ui-textarea v-model="datos.certificado.complement" class="ui-span-full" label="Información complementaria" rows="3" :max="500" maxlength="500" hint="Opcional. Sale en el certificado." placeholder="Por ejemplo: Certificado inicial para contratación de estudios" />
            </ui-form-grid>
        </ui-panel>
        <template v-else>
            <ui-panel title="Motivo de la modificación">
                <saldo-paa :saldo="datos.saldo" />
                <ui-alert v-if="datos.saldo.minimum > 0" tone="warning" hint>El valor en la vigencia no puede quedar por debajo de {{ minimo }}, y los códigos ya certificados o solicitados no se pueden quitar.</ui-alert>
                <ui-textarea v-model="datos.motivo" label="¿Por qué se modifica este PAA?" required rows="2" :max="300" maxlength="300" :error="error('motivo')" />
            </ui-panel>
            <formulario-paa :form="datos.form" :catalogos="catalogos" :faltantes="faltantes" />
        </template>`,
};
