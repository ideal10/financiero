/**
 * Las listas de los parámetros de nómina: se ofrece lo activo y se conserva lo que ya estaba
 * guardado, aunque esté inactivo o ya no exista. Lo que no se escogió va como "".
 */
const texto = ({ codigo, nombre }) => `${codigo} - ${nombre}`;

/** Para <ui-combobox>. `escribir` dice cada una; por defecto, "07 - Bonificación". */
export function opcionesDe(lista, escogidos, escribir = texto) {
    const guardados = [escogidos].flat().filter((codigo) => codigo !== "");
    const todas = lista ?? [];
    const visibles = todas.filter(({ codigo, activo }) => activo !== false || guardados.includes(codigo));

    return [
        ...visibles.map((opcion) => ({ value: opcion.codigo, label: escribir(opcion) + (opcion.activo === false ? " (inactivo)" : "") })),
        ...guardados.filter((codigo) => !todas.some((opcion) => opcion.codigo === codigo)).map((codigo) => ({ value: codigo, label: `${codigo} - (ya no existe)` })),
    ];
}

/** Lo escogido, para quien solo consulta. */
export const textoEscogido = (lista, codigo, escribir = texto) => opcionesDe(lista, codigo, escribir).find(({ value }) => value === codigo)?.label ?? "Ninguno";

/** <campo-opcion v-model :lista>: uno de una lista larga, que se busca al escribir. Lo demás pasa a <ui-combobox>. */
export const CampoOpcion = {
    inheritAttrs: false,
    props: {
        modelValue: { type: String, default: "" },
        lista: { type: Array, default: () => [] },
        escribir: { type: Function, default: texto },
        required: { type: Boolean, default: false },
        /** Lo que dice vacío; en un filtro, "Todas". */
        placeholder: { type: String, default: "" },
    },
    emits: ["update:modelValue"],
    methods: { opcionesDe },
    template: `
        <ui-combobox v-bind="$attrs" :required="required" :clearable="!required" :placeholder="placeholder || (required ? 'Seleccione' : 'Ninguno')" :model-value="modelValue" :options="opcionesDe(lista, modelValue, escribir)" @update:model-value="$emit('update:modelValue', $event ?? '')" />`,
};
