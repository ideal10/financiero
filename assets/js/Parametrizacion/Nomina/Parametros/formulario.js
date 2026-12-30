/** Qué variable usa la nómina para cada pago; al lado, para cada aporte, y quién la aprueba. */
import { CampoTercero } from "../comun/campo_tercero.js";
import { BotonNorma } from "../comun/norma.js";
import { CampoOpcion, textoEscogido } from "../comun/opciones.js";
import { propsFormulario } from "../comun/pantallas.js";
import { APORTES, PAGOS, PARAMETROS } from "./parametros.js";

/** El nombre de una retención ya trae su código. */
const escribirCon = (lista) => (lista === "retenciones" ? ({ nombre }) => nombre : undefined);

const GrupoParametros = {
    components: { BotonNorma, CampoOpcion },
    props: { ...propsFormulario, grupo: { type: Object, required: true }, columnas: { type: Number, default: 2 } },
    computed: {
        campos() {
            return this.grupo.campos.map((campo) => {
                const { nombre, lista, norma, requerido } = this.opciones.campos[campo];
                return { campo, nombre, norma, requerido, lista: this.opciones.listas[lista], escribir: escribirCon(lista) };
            });
        },
        /** Una vez cada norma, aunque explique varios campos. */
        normas() {
            return [...new Set(this.campos.map(({ norma }) => norma).filter(Boolean))].map((clave) => this.opciones.normas[clave]).filter(Boolean);
        },
        leidos() {
            return this.campos.map(({ campo, nombre, lista, escribir }) => ({ label: nombre, value: textoEscogido(lista, this.form[campo], escribir), wide: true }));
        },
    },
    template: `
        <ui-panel :title="grupo.titulo">
            <template v-if="normas.length" #actions><boton-norma v-for="norma in normas" :key="norma.titulo" :etiqueta="'Norma: ' + norma.titulo" :norma="norma" /></template>
            <ui-form-grid v-if="editable" :columns="columnas">
                <campo-opcion v-for="dato in campos" :key="dato.campo" v-model="form[dato.campo]" :lista="dato.lista" :escribir="dato.escribir" :label="dato.nombre" :required="dato.requerido" :error="errores[dato.campo]" />
            </ui-form-grid>
            <ui-details v-else :items="leidos" />
        </ui-panel>`,
};

export const PagosParametros = {
    components: { GrupoParametros },
    props: propsFormulario,
    data: () => ({ PAGOS }),
    template: '<grupo-parametros v-for="grupo in PAGOS" :key="grupo.titulo" v-bind="$props" :grupo="grupo" />',
};

export const AportesParametros = {
    components: { CampoTercero, GrupoParametros },
    props: propsFormulario,
    data: () => ({ APORTES, api: PARAMETROS.api }),
    template: `
        <grupo-parametros v-for="grupo in APORTES" :key="grupo.titulo" v-bind="$props" :grupo="grupo" :columnas="1" />
        <ui-panel title="Quién la aprueba">
            <campo-tercero v-if="editable" v-model="form.aprueba" :api="api" label="Aprueba la nómina" clearable :error="errores.aprueba" />
            <ui-details v-else :items="[{ label: 'Aprueba la nómina', value: form.aprueba ? form.aprueba.code + ' ' + form.aprueba.name : 'Nadie', wide: true }]" />
        </ui-panel>`,
};
