/** El porcentaje del parafiscal y, por sector, sus conceptos contables. */
import { quitarFila } from "../comun/filas.js";
import { BotonNorma } from "../comun/norma.js";
import { CampoOpcion, textoEscogido } from "../comun/opciones.js";
import { propsFormulario } from "../comun/pantallas.js";
import { CONCEPTOS, TIPOS, lineaVacia } from "./parafiscal.js";

export const FormularioParafiscal = {
    components: { BotonNorma, CampoOpcion },
    props: propsFormulario,
    data: () => ({ CONCEPTOS, TIPOS }),
    computed: {
        /** El primer sector sin conceptos; "" si ya están todos. */
        sectorLibre() {
            return Object.keys(this.opciones.sectores ?? {}).find((sector) => !this.isUsado(sector)) ?? "";
        },
    },
    methods: {
        isUsado(sector) {
            return this.form.lineas.some((linea) => linea.sector === sector);
        },
        tituloDe({ sector }) {
            return `Conceptos contables${sector === "N/A" ? "" : ` · Sector ${(this.opciones.sectores?.[sector] ?? sector).toLowerCase()}`}`;
        },
        /** Un sector va una sola vez: la nómina solo lee la primera fila de cada uno. */
        sectoresDe(linea) {
            return Object.entries(this.opciones.sectores ?? {}).map(([value, label]) => ({ value, label, disabled: value !== linea.sector && this.isUsado(value) }));
        },
        errorDe(linea, { campo, requerido }) {
            return this.errores.lineas && requerido && linea[campo] === "" ? "Escoja el concepto" : "";
        },
        leidos(linea) {
            return CONCEPTOS.map(({ campo, nombre }) => ({ label: nombre, value: textoEscogido(this.opciones.conceptos?.[campo], linea[campo]), wide: true }));
        },
        agregar() {
            this.form.lineas.push(lineaVacia(this.sectorLibre));
        },
        quitar(linea) {
            const isEscrita = CONCEPTOS.some(({ campo }) => linea[campo] !== "");
            return quitarFila(this.form.lineas, linea, "¿Quitar el sector?", isEscrita ? `${this.opciones.sectores[linea.sector]}, con los conceptos que ya escogió.` : "");
        },
    },
    template: `
        <ui-panel title="El aporte">
            <template #actions><boton-norma v-for="(norma, clave) in opciones.normas" :key="clave" :etiqueta="'Norma: ' + norma.titulo" :norma="norma" /></template>
            <ui-form-grid v-if="editable" :columns="2">
                <ui-input v-model="form.nombre" class="ui-span-full" label="Nombre" required maxlength="200" autocomplete="off" :error="errores.nombre" />
                <ui-segmented v-model="form.tipo" label="Tipo" required :options="TIPOS" hint="El aporte lo paga la entidad; el descuento, el empleado." :error="errores.tipo" />
                <ui-money-input v-model="form.porcentaje" label="Porcentaje" required symbol="%" :decimals="4" placeholder="Ej. 0.522" :error="errores.porcentaje" />
            </ui-form-grid>
            <ui-details v-else :items="[{ label: 'Tipo', value: form.tipo === 'A' ? 'Aporte' : 'Descuento' }, { label: 'Porcentaje', value: form.porcentaje + ' %' }]" />
        </ui-panel>
        <ui-panel v-for="linea in form.lineas" :key="linea.id" :title="tituloDe(linea)">
            <template v-if="editable && form.lineas.length > 1" #actions><ui-button size="sm" icon="trash" @click="quitar(linea)">Quitar el sector</ui-button></template>
            <ui-form-grid v-if="editable" :columns="2">
                <ui-select v-model="linea.sector" class="ui-span-full" label="Sector" required :options="sectoresDe(linea)" />
                <campo-opcion v-for="concepto in CONCEPTOS" :key="concepto.campo" v-model="linea[concepto.campo]" :lista="opciones.conceptos?.[concepto.campo]" :label="concepto.nombre" :required="concepto.requerido" :error="errorDe(linea, concepto)" />
            </ui-form-grid>
            <ui-details v-else :items="leidos(linea)" />
        </ui-panel>
        <ui-alert v-if="errores.lineas" tone="danger">{{ errores.lineas }}</ui-alert>
        <ui-button-group v-if="editable && sectorLibre"><ui-button icon="add" @click="agregar">Agregar otro sector</ui-button></ui-button-group>`,
};
