/**
 * <boton-norma :norma :vigencia>: abre el porqué de un parámetro, el artículo que lo dice y el
 * enlace a la página oficial. Los textos vienen de NormaRepository::catalogo(). Con vigencia
 * muestra las normas de ese año y las que rigen siempre; si cambia cada año y falta la de ese,
 * lo dice. Las pantallas con el estilo anterior usan Components/norma_consulta.js.
 */
export const BotonNorma = {
    props: {
        /** Un concepto del catálogo, o nada mientras carga: no se ve. */
        norma: { type: Object, default: null },
        vigencia: { type: [Number, String], default: "" },
        etiqueta: { type: String, default: "Norma" },
    },
    data: () => ({ isAbierta: false }),
    computed: {
        citas() {
            return this.norma.citas.filter(({ vigencia }) => vigencia === null || String(vigencia) === String(this.vigencia));
        },
        aviso() {
            if (this.norma.cambia_cada_anio && !this.citas.some(({ vigencia }) => vigencia !== null)) {
                return `La norma de ${this.vigencia || "esta vigencia"} todavía no está cargada.`;
            }
            return this.citas.length ? "" : "Todavía no hay normas cargadas para este concepto.";
        },
    },
    methods: {
        datos: ({ articulo, vigencia, dice }) => [
            { label: "Artículo", value: articulo },
            { label: "Vigencia", value: vigencia ?? "Rige siempre" },
            { label: "Qué dice", value: dice, wide: true },
        ],
    },
    template: `
        <template v-if="norma">
            <ui-button size="sm" icon="book" :title="'Por qué: ' + norma.titulo" :aria-label="etiqueta + ': ' + norma.titulo" @click="isAbierta = true">{{ etiqueta }}</ui-button>
            <ui-modal v-model="isAbierta" size="lg" :title="norma.titulo" :description="norma.porque">
                <ui-panel v-for="cita in citas" :key="cita.id" :title="cita.norma">
                    <template #actions><ui-button size="sm" icon="external" :href="cita.enlace" target="_blank">Leer la norma</ui-button></template>
                    <ui-details :items="datos(cita)" />
                </ui-panel>
                <ui-alert v-if="aviso" tone="warning">{{ aviso }}</ui-alert>
            </ui-modal>
        </template>`,
};
