/** Parametrización > Nómina > Normas de nómina: Ver (docs/es/gestion-humana/normas.md). */
import { montarVer, propsFormulario } from "../comun/pantallas.js";
import { NORMA } from "./norma.js";

const LecturaNorma = {
    props: propsFormulario,
    computed: {
        concepto() {
            return this.opciones.conceptos.find(({ clave }) => clave === this.registro.concepto) ?? {};
        },
        datos() {
            const { norma, articulo, vigencia, dice } = this.registro;
            return [
                { label: "Norma", value: norma },
                { label: "Artículo", value: articulo },
                { label: "Vigencia", value: vigencia ?? "Rige siempre" },
                { label: "Qué dice", value: dice, wide: true },
                { label: "Por qué se aplica", value: this.concepto.porque, wide: true },
            ];
        },
    },
    template: `
        <ui-panel :title="concepto.titulo">
            <template #actions><ui-button size="sm" icon="external" :href="registro.enlace" target="_blank">Leer la norma</ui-button></template>
            <ui-details :items="datos" />
        </ui-panel>`,
};

montarVer(NORMA, { Formulario: LecturaNorma, notaLectura: "Ideal 10 mantiene las normas para todas las entidades: aquí solo se consultan." });
