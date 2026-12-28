/** Step 3: who asks and for what. Both are copied from the certificates and can be changed. */
export const PasoSolicitante = {
    props: { formulario: { type: Object, required: true } },
    template: `
        <ui-panel title="¿Quién solicita y para qué?">
            <ui-select v-model="formulario.datos.area" label="Área solicitante" required placeholder="Seleccione" :options="formulario.areas" />
            <ui-textarea v-model="formulario.datos.purpose" label="Objeto" required placeholder="Se copia del certificado y se puede cambiar" />
        </ui-panel>`,
};
