/** <ventana-reabrir v-model :cuenta :cierre @reabierta>: asks why a closed reconciliation is reopened, which the audit log keeps. */
import { alert, dateRange, toast } from "../../../stylebook/index.js";
import { api } from "./conciliacion.js";

const { computed, ref, watch } = Vue;

export const VentanaReabrir = {
    props: {
        modelValue: { type: Boolean, required: true },
        cuenta: { type: String, required: true },
        /** CierreConciliacionRecord: its dates may not be the ones on screen. */
        cierre: { type: Object, required: true },
    },
    emits: ["update:modelValue", "reabierta"],
    setup(props, { emit }) {
        const motivo = ref("");
        const isRevisado = ref(false);
        const isGuardando = ref(false);

        watch(() => props.modelValue, () => {
            motivo.value = "";
            isRevisado.value = false;
        });

        return {
            motivo, isGuardando,
            descripcion: computed(() => `Cuenta ${props.cuenta} ${dateRange(props.cierre.date_from, props.cierre.date_to)}`),
            error: computed(() => (isRevisado.value && motivo.value.trim() === "" ? "Escriba el motivo para reabrir la conciliación" : "")),
            async reabrir() {
                isRevisado.value = true;
                if (motivo.value.trim() === "" || isGuardando.value) {
                    return;
                }
                isGuardando.value = true;
                const { date_from: fecha_inicial, date_to: fecha_final } = props.cierre;
                const respuesta = await api.post("reabrir", { cuenta: props.cuenta, fecha_inicial, fecha_final, motivo: motivo.value });
                isGuardando.value = false;
                if (!respuesta.status) {
                    alert({ title: "No se reabrió", message: respuesta.msg, tone: "danger" });
                    return;
                }
                toast.success(respuesta.msg);
                emit("update:modelValue", false);
                emit("reabierta");
            },
        };
    },
    template: `
        <ui-modal :model-value="modelValue" title="Reabrir la conciliación" :description="descripcion" @update:model-value="$emit('update:modelValue', $event)">
            <ui-textarea v-model="motivo" label="Motivo" required rows="3" placeholder="Escriba por qué se reabre" hint="Queda en Auditoría." :error="error" />
            <template #footer="{ close }">
                <ui-button label="Cancelar" @click="close" />
                <ui-button variant="primary" label="Reabrir la conciliación" :loading="isGuardando" @click="reabrir" />
            </template>
        </ui-modal>`,
};
