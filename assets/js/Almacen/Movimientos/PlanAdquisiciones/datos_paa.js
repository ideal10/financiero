/** <datos-paa :paa>: the data of an entry to read, by groups: what it is and how much, when, how it is contracted and who answers for it. */
export const DatosPaa = {
    /** Paa::toArray(). */
    props: { paa: { type: Object, required: true } },
    computed: {
        grupos() {
            const { paa } = this;
            return [
                { datos: [
                    { label: "Descripción", value: paa.description, wide: true },
                    { label: "Valor total estimado", value: paa.total, format: "money", accent: true },
                    { label: "Valor en la vigencia", value: paa.current_year, format: "money" },
                    { label: "Vigencias futuras", value: paa.future_years === "Si" ? `Sí · ${paa.future_status}` : "No requiere" },
                ] },
                { titulo: "Programación", datos: [
                    { label: "Fecha de creación", value: paa.registered_on, format: "date" },
                    { label: "Inicio estimado", value: paa.start_date, format: "date" },
                    { label: "Duración estimada", value: paa.duration },
                ] },
                { titulo: "Contratación", datos: [
                    { label: "Modalidad de selección", value: paa.method_name },
                    { label: "Fuente de los recursos", value: paa.source_name },
                ] },
                { titulo: "Responsable", datos: [
                    { label: "Nombre", value: paa.responsible_name },
                    { label: "Cargo", value: paa.responsible_position },
                ] },
            ];
        },
    },
    template: `
        <template v-for="(grupo, index) in grupos" :key="index">
            <ui-step-title v-if="grupo.titulo" :title="grupo.titulo" />
            <ui-details :items="grupo.datos" />
        </template>`,
};
