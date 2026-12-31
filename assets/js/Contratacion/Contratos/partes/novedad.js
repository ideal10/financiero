/** <ventana-novedad v-model :contrato="id" :tipos :hoy @guardada>: registra una novedad. Los campos los dice el servidor (TipoNovedad::campos()). */
import { alert } from "../../../stylebook/index.js";
import { api } from "../../comun/contratos.js";

const { computed, reactive, ref, watch } = Vue;

const MAXIMO_PDF = 20 * 1024 * 1024;

export const VentanaNovedad = {
    props: { modelValue: { type: Boolean, required: true }, contrato: { type: Number, required: true }, tipos: { type: Array, required: true }, hoy: { type: String, required: true } },
    emits: ["update:modelValue", "guardada"],
    setup(props, { emit }) {
        const vacio = () => ({ tipo: "", fecha: props.hoy, descripcion: "", numero: "", hasta: "", parte: "", valor: null, avance: "", pdf: null });
        const form = reactive(vacio());
        const error = ref({});
        const isGuardando = ref(false);
        watch(() => props.modelValue, (isAbierta) => {
            if (isAbierta) {
                Object.assign(form, vacio());
                error.value = {};
            }
        });
        const campos = computed(() => props.tipos.find(({ value }) => value === form.tipo)?.campos ?? {});

        async function guardar() {
            if (isGuardando.value) {
                return;
            }
            error.value = {};
            isGuardando.value = true;
            const respuesta = await api.post("registrar", { id: props.contrato, ...form });
            isGuardando.value = false;
            if (respuesta.status) {
                emit("guardada", respuesta.msg);
            } else if (respuesta.campo) {
                error.value = { [respuesta.campo]: respuesta.msg };
            } else {
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
            }
        }
        return { form, error, campos, isGuardando, guardar, MAXIMO_PDF };
    },
    template: `
        <ui-modal :model-value="modelValue" title="Registrar novedad" size="lg" persistent @update:model-value="$emit('update:modelValue', $event)">
            <ui-form-grid>
                <ui-select v-model="form.tipo" label="Tipo" required placeholder="Escoja" :options="tipos" :error="error.tipo" />
                <ui-date-input v-model="form.fecha" label="Fecha" required :max="hoy" :error="error.fecha" />
                <ui-input v-if="campos.numero" v-model="form.numero" :label="campos.numero.nombre" :required="campos.numero.obligatorio" maxlength="200" :error="error.numero" />
                <ui-date-input v-if="campos.hasta" v-model="form.hasta" :label="campos.hasta.nombre" :required="campos.hasta.obligatorio" :error="error.hasta" />
                <ui-input v-if="campos.parte" v-model="form.parte" :label="campos.parte.nombre" :required="campos.parte.obligatorio" maxlength="200" :error="error.parte" />
                <ui-money-input v-if="campos.valor" v-model="form.valor" :label="campos.valor.nombre" :required="campos.valor.obligatorio" :error="error.valor" />
                <ui-input v-if="campos.avance" v-model="form.avance" :label="campos.avance.nombre" :required="campos.avance.obligatorio" inputmode="decimal" suffix="%" :error="error.avance" />
                <ui-textarea v-model="form.descripcion" class="ui-span-full" label="Descripción" :required="form.tipo === 'observacion'" :max="2000" :error="error.descripcion" />
                <ui-file-input v-model="form.pdf" class="ui-span-full" label="PDF" hint="Opcional: el acta, el otrosí, la póliza o el informe." accept=".pdf" :max-size="MAXIMO_PDF" :error="error.pdf" />
            </ui-form-grid>
            <template #footer="{ close }">
                <ui-button @click="close">Cancelar</ui-button>
                <ui-button variant="primary" icon="save" :loading="isGuardando" @click="guardar">Registrar la novedad</ui-button>
            </template>
        </ui-modal>`,
};
