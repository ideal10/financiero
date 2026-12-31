/** Las funciones de un contrato: se escriben una vez y quedan para los siguientes certificados. */
import { toast } from "../../../stylebook/index.js";

export const VentanaFunciones = {
    /** contrato: la fila de la tabla, o null si está cerrada. */
    props: { api: { type: Object, required: true }, contrato: { type: Object, default: null }, maximo: { type: Number, required: true } },
    emits: ["cerrar", "guardadas"],
    data: () => ({ texto: "", error: "", isGuardando: false }),
    watch: {
        contrato(contrato) {
            this.texto = (contrato?.funciones ?? []).join("\n");
            this.error = "";
        },
    },
    methods: {
        async guardar() {
            if (this.isGuardando) {
                return;
            }
            const { id } = this.contrato;
            this.isGuardando = true;
            const respuesta = await this.api.post("guardarFunciones", { contrato: id, funciones: this.texto });
            this.isGuardando = false;
            if (!respuesta.status) {
                this.error = respuesta.msg;
                return;
            }
            toast.success(respuesta.funciones.length ? "Funciones guardadas" : "El contrato quedó sin funciones");
            this.$emit("guardadas", { id, funciones: respuesta.funciones });
        },
    },
    template: `
        <ui-modal :model-value="contrato !== null" size="lg" persistent :title="'Funciones del contrato ' + (contrato?.etiqueta ?? '')" :description="contrato?.objeto">
            <ui-textarea v-model="texto" rows="12" :max="maximo" label="Funciones, una por renglón" hint="El certificado las numera. Quedan guardadas para los próximos certificados de este contrato." :error="error" />
            <template #footer>
                <ui-button label="Cancelar" :disabled="isGuardando" @click="$emit('cerrar')" />
                <ui-button variant="primary" icon="save" label="Guardar" :loading="isGuardando" @click="guardar" />
            </template>
        </ui-modal>`,
};
