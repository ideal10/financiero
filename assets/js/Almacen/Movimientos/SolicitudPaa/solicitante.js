/** <solicitante v-model :empleados :error>: the employee who makes the request and signs it, one with an active position. */
const COLUMNAS = [
    { key: "document", label: "Documento", align: "center", fit: true },
    { key: "name", label: "Nombre" },
    { key: "position_name", label: "Cargo" },
];

export const Solicitante = {
    props: {
        /** empleadoDesdeServidor() of solicitud.js, or null. */
        modelValue: { type: Object, default: null },
        empleados: { type: Array, required: true },
        error: { type: String, default: "" },
    },
    emits: ["update:modelValue"],
    data: () => ({ COLUMNAS }),
    template: `
        <ui-lookup label="Quién solicita" required title="Elegir quién solicita" placeholder="Clic para buscar al empleado que hace y firma la solicitud" search-placeholder="Nombre, documento o cargo"
            :columns="COLUMNAS" :items="empleados" code-key="document" name-key="title" row-key="key" :error="error" :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event)" />`,
};
