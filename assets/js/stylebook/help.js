/** <help-drawer v-model :module>: the help articles of the module, read the first time it opens. */
import { page } from "./page.js";
import { read } from "./server.js";

export const HelpDrawer = {
    props: { modelValue: { type: Boolean, required: true }, module: { type: Number, default: null } },
    emits: ["update:modelValue"],
    data: () => ({ help: null }),
    computed: {
        articles() {
            return (this.help?.articles ?? []).map((article) => ({ label: article.title, href: article.url, icon: "book", target: "_blank" }));
        },
        homeUrl() {
            return this.help?.url ?? `${page.url}/principal/ayuda`;
        },
        note() {
            if (this.help === null) {
                return "Cargando…";
            }
            if (!this.help.status) {
                return this.help.message ?? "La ayuda no está disponible en este momento. Intente de nuevo más tarde.";
            }
            return this.articles.length ? "" : "Todavía no hay artículos de ayuda para este módulo.";
        },
    },
    watch: {
        async modelValue(isOpen) {
            if (isOpen && !this.help?.status) {
                this.help = null;
                this.help = await read(`principal/ayuda-rapida${this.module === null ? "" : `?modulo=${this.module}`}`);
            }
        },
    },
    template: `
        <ui-drawer :model-value="modelValue" size="sm" :title="help?.title ?? 'Ayuda'" @update:model-value="$emit('update:modelValue', $event)">
            <p v-if="note">{{ note }}</p>
            <ui-list :items="articles" />
            <template #footer><ui-button :href="homeUrl" target="_blank" icon-end="external">Abrir el centro de ayuda</ui-button></template>
        </ui-drawer>`,
};
