/**
 * <period-field v-model:from v-model:to>: from and to in one field, for a
 * screen that keeps them apart, as the server reads them. Each date limits the
 * other. It says "Periodo" when it is not given a label, and it takes `ui-span-2` in a grid and
 * `ui-span-3` in a line of filters, so the two dates stay side by side.
 */
export const PeriodField = {
    props: { from: { type: String, required: true }, to: { type: String, required: true } },
    emits: ["update:from", "update:to"],
    methods: {
        change({ from, to }) {
            this.$emit("update:from", from ?? "");
            this.$emit("update:to", to ?? "");
        },
    },
    template: `<ui-date-range label="Periodo" :model-value="{ from, to }" @update:model-value="change" />`,
};
