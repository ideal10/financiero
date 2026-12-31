/** The document in a window over Buscar: to read it, or to edit it with the pencil. */
import { alert, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { DatosFirma, firmaVacia, guardarFirma, paraEditar } from "./datos.js";
import { api, estadoDe } from "./firmas.js";

const { computed, reactive, ref } = Vue;

export const VentanaFirma = {
    components: { DatosFirma },
    emits: ["guardada"],
    setup(_props, { emit }) {
        const id = ref(0);
        const firma = reactive(firmaVacia());
        const estado = ref(null);
        const modulos = ref([]);
        const errores = ref({});
        const isAbierta = ref(false);
        const isEditable = ref(false);
        const isGuardando = ref(false);
        const cambios = reactive(useUnsavedChanges(() => (isAbierta.value ? firma : null)));

        function cerrar() {
            isAbierta.value = false;
            cambios.markSaved();
        }

        return {
            id, firma, estado, modulos, errores, isAbierta, isEditable, isGuardando, cambios,
            titulo: computed(() => `${isEditable.value ? "Editar" : "Ver"} firma pdf ${id.value}`),
            /** From outside. */
            async abrir(numero, editable) {
                const respuesta = await api.post("datos", { id: numero });
                if (!respuesta.status) {
                    alert({ title: respuesta.msg, tone: "danger" });
                    return;
                }
                id.value = numero;
                isEditable.value = editable;
                Object.assign(firma, paraEditar(respuesta.firma));
                estado.value = estadoDe(respuesta.firma.estado === "1");
                modulos.value = respuesta.modulos;
                errores.value = {};
                isAbierta.value = true;
                cambios.markSaved();
            },
            async salir() {
                if (await cambios.canDiscard()) {
                    cerrar();
                }
            },
            async guardar() {
                if (isGuardando.value) {
                    return;
                }
                isGuardando.value = true;
                const respuesta = await guardarFirma(id.value, firma);
                isGuardando.value = false;
                errores.value = respuesta.errores ?? {};
                if (respuesta.status) {
                    cerrar();
                    toast.success(respuesta.msg);
                    emit("guardada");
                }
            },
        };
    },
    template: `
        <ui-modal :model-value="isAbierta" size="xl" :title="titulo" @close="salir">
            <div class="ui-page__bar"><ui-status v-bind="estado" /><ui-form-status :dirty="cambios.isDirty" /></div>
            <datos-firma :firma="firma" :modulos="modulos" :errores="errores" :editable="isEditable" />
            <template #footer>
                <ui-button :label="isEditable ? 'Cancelar' : 'Cerrar'" @click="salir" />
                <ui-button v-if="isEditable" variant="primary" icon="save" label="Guardar" :disabled="isGuardando" @click="guardar" />
            </template>
        </ui-modal>`,
};
