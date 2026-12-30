/** <cambios-paa :cambios :antes :despues>: the data of the entry that change, side by side. */
export const CambiosPaa = {
    props: {
        /** What the server gives: {cambios, codigos_agregados, codigos_quitados}. */
        cambios: { type: Object, required: true },
        antes: { type: String, required: true },
        despues: { type: String, required: true },
    },
    computed: {
        columnas() {
            return [{ key: "label", label: "Dato" }, { key: "before", label: this.antes, format: (valor) => valor || "—" }, { key: "after", label: this.despues, format: (valor) => valor || "—" }];
        },
        filas() {
            const { cambios, codigos_agregados: agregados, codigos_quitados: quitados } = this.cambios;
            const escribir = ({ code, name }) => `${code} ${name}`;
            return [
                ...cambios,
                ...agregados.map((codigo) => ({ label: "Código UNSPSC", before: "", after: `Se agrega ${escribir(codigo)}` })),
                ...quitados.map((codigo) => ({ label: "Código UNSPSC", before: escribir(codigo), after: "Se quita" })),
            ].map((fila, id) => ({ id, ...fila }));
        },
    },
    template: `<ui-table :columns="columnas" :rows="filas" empty="El PAA ya tiene estos datos." />`,
};
