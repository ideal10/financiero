/**
 * <appearance-drawer v-model>: how each user wants to see the screens, among
 * what the library offers. Each choice is a data attribute of <html> and is
 * kept in this browser under the same name; Vistas/Templates/stylebook.php
 * puts them on the page before it paints.
 */
const { reactive } = Vue;
const root = document.documentElement;

/** `initial` is what a page has when nothing was chosen; `isList` is for more options than fit side by side. */
const CHOICES = [
    { key: "uiFont", label: "Tipo de letra", initial: "noto", options: [{ value: "noto", label: "Noto Sans" }, { value: "inter", label: "Inter" }] },
    { key: "uiColors", label: "Colores", initial: "current", options: [{ value: "current", label: "Actuales" }, { value: "proposed", label: "Propuestos" }] },
    { key: "uiText", label: "Tamaño de la letra", initial: "normal", isList: true, options: [{ value: "small", label: "Pequeña" }, { value: "normal", label: "Normal" }, { value: "large", label: "Grande" }, { value: "larger", label: "Muy grande" }] },
    { key: "uiDensity", label: "Densidad", initial: "normal", options: [{ value: "normal", label: "Normal" }, { value: "dense", label: "Densa" }], hint: "La densa muestra más filas." },
];

/** What the page has; a value that is not offered counts as the initial one. */
const chosen = reactive(Object.fromEntries(CHOICES.map(({ key, initial, options }) => {
    const isOffered = options.some(({ value }) => value === root.dataset[key]);
    return [key, isOffered ? root.dataset[key] : initial];
})));

function choose(key, value) {
    chosen[key] = value;
    root.dataset[key] = value;
    try {
        localStorage.setItem(key, value);
    } catch {
        // A browser with storage off keeps nothing; the page changes the same.
    }
}

export const AppearanceDrawer = {
    props: { modelValue: { type: Boolean, required: true } },
    emits: ["update:modelValue"],
    setup: () => ({ CHOICES, chosen, choose, restore: () => CHOICES.forEach(({ key, initial }) => choose(key, initial)) }),
    template: `
        <ui-drawer :model-value="modelValue" size="sm" title="Apariencia" @update:model-value="$emit('update:modelValue', $event)">
            <component :is="isList ? 'ui-select' : 'ui-segmented'" v-for="{ key, label, options, hint, isList } in CHOICES" :key="key" :label="label" :hint="hint" :options="options" :model-value="chosen[key]" @update:model-value="choose(key, $event)" />
            <template #footer><ui-button icon="undo" label="Dejar como estaba al principio" @click="restore" /></template>
        </ui-drawer>`,
};
