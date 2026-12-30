/** <campo-tercero :api v-model label>: un tercero activo, {code, name}, que se busca en `terceros` (TerceroSearch::find()). */
const COLUMNAS = [
    { key: "code", label: "Documento", secondary: "document_type", fit: true },
    { key: "name", label: "Nombre", secondary: "contact" },
    { key: "person", label: "Persona", fit: true },
];

const PERSONAS = [{ value: "", label: "Todas" }, { value: "1", label: "Jurídica" }, { value: "2", label: "Natural" }];

export const CampoTercero = {
    inheritAttrs: false,
    /** Lo que da server(). */
    props: { api: { type: Object, required: true } },
    data: () => ({ COLUMNAS, PERSONAS, persona: "" }),
    methods: {
        async buscar(texto) {
            const respuesta = await this.api.post("terceros", { keyword: texto, person: this.persona }, { quiet: true });
            if (!respuesta.status) {
                throw new Error(respuesta.msg);
            }
            return { rows: respuesta.data.map(({ document, ...tercero }) => ({ ...tercero, code: document })), total: respuesta.total };
        },
        filtrar(persona, buscar) {
            this.persona = persona;
            buscar();
        },
    },
    template: `
        <ui-lookup v-bind="$attrs" :columns="COLUMNAS" :search="buscar" search-placeholder="Documento o nombre">
            <template #filters="{ search }"><ui-segmented class="ui-span-auto" label="Persona" :model-value="persona" :options="PERSONAS" @update:model-value="filtrar($event, search)" /></template>
        </ui-lookup>`,
};
