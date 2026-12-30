/**
 * <paged-lookup :api route="terceros" :read :extra v-model>: a <ui-lookup>
 * whose rows the server searches and gives in pages. The route takes
 * {search, limite_pagina, pagina_actual} and answers {data, total_pages,
 * total_records}. Everything else goes on to <ui-lookup>.
 */
import { PAGE_SIZES } from "./search.js";

export const PagedLookup = {
    inheritAttrs: false,
    props: {
        /** What server() gives. */
        api: { type: Object, required: true },
        route: { type: String, required: true },
        /** (item of the server) => the row, with its `code` and `name`. */
        read: { type: Function, required: true },
        /** What else the route needs. */
        extra: { type: Object, default: () => ({}) },
    },
    data: () => ({ text: "", page: 1, pages: 1, perPage: PAGE_SIZES[0], PAGE_SIZES }),
    methods: {
        /** Opens the search window from outside, through a ref. */
        open() {
            this.$refs.lookup.open();
        },
        async find(text) {
            if (text !== this.text) {
                Object.assign(this, { text, page: 1 });
            }
            const answer = await this.api.post(this.route, { ...this.extra, search: text, limite_pagina: this.perPage || "", pagina_actual: this.page }, { quiet: true });
            if (!answer.data) {
                throw new Error(answer.msg);
            }
            this.pages = answer.total_pages;
            return { rows: answer.data.map(this.read), total: answer.total_records };
        },
        change(changes, search) {
            Object.assign(this, changes);
            search();
        },
    },
    template: `
        <ui-lookup ref="lookup" v-bind="$attrs" :search="find" @update:model-value="page = 1">
            <template #filters="{ search }">
                <ui-pagination class="ui-span-full" :page="page" :pages="pages" :per-page="perPage" :per-page-options="PAGE_SIZES" @change="change({ page: $event }, search)" @per-page="change({ perPage: $event, page: 1 }, search)" />
            </template>
        </ui-lookup>`,
};
