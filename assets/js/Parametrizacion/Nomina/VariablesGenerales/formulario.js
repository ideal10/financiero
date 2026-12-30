/** <formulario-generales> y <aportes-generales>: los valores del año y a quién se pagan los aportes, para Crear, Editar y Ver. Sin `editable` solo se leen. */
import { BotonNorma } from "../comun/norma.js";
import { CampoTercero } from "../comun/campo_tercero.js";
import { GRUPOS, TERCEROS, api } from "./generales.js";

const props = {
    /** formularioVacio() de generales.js; los campos escriben en él. */
    form: { type: Object, required: true },
    /** `opciones` del servidor: normas y maximo_horas. */
    opciones: { type: Object, default: () => ({}) },
    errores: { type: Object, default: () => ({}) },
    editable: { type: Boolean, default: false },
};

const FORMATOS = { pesos: { format: "money" }, entero: {}, porcentaje: {} };

export const FormularioGenerales = {
    components: { BotonNorma },
    props,
    data: () => ({ GRUPOS }),
    methods: {
        /** Lo que se lee, para <ui-details>. */
        leidos(campos) {
            return campos.map(({ campo, nombre, tipo, norma }) => ({
                key: campo, label: nombre, norma, value: tipo === "porcentaje" ? `${this.form[campo]} %` : this.form[campo], ...FORMATOS[tipo],
            }));
        },
        ayuda({ campo }) {
            return campo === "horas_mensuales" && this.opciones.maximo_horas ? `De 1 a ${this.opciones.maximo_horas}` : "";
        },
    },
    template: `
        <ui-panel v-for="(grupo, index) in GRUPOS" :key="grupo.titulo" :title="grupo.titulo">
            <ui-form-grid v-if="editable" :columns="2">
                <ui-input v-if="index === 0" v-model="form.vigencia" class="ui-span-full" label="Vigencia" required inputmode="numeric" maxlength="4" autocomplete="off" :error="errores.vigencia" />
                <template v-for="dato in grupo.campos" :key="dato.campo">
                    <ui-input v-if="dato.tipo === 'entero'" v-model="form[dato.campo]" type="number" min="0" step="1" :label="dato.nombre" :required="dato.requerido" :hint="ayuda(dato)" :error="errores[dato.campo]">
                        <template #after><boton-norma :norma="opciones.normas?.[dato.norma]" :vigencia="form.vigencia" /></template>
                    </ui-input>
                    <ui-money-input v-else v-model="form[dato.campo]" :class="{ 'ui-span-full': dato.ancho }" :symbol="dato.tipo === 'porcentaje' ? '%' : '$'" :label="dato.nombre" :required="dato.requerido" :error="errores[dato.campo]">
                        <template #after><boton-norma :norma="opciones.normas?.[dato.norma]" :vigencia="form.vigencia" /></template>
                    </ui-money-input>
                </template>
            </ui-form-grid>
            <template v-else>
                <ui-details :items="leidos(grupo.campos)" />
                <ui-button-group><boton-norma v-for="dato in grupo.campos.filter(({ norma }) => norma)" :key="dato.campo" :etiqueta="'Norma: ' + dato.nombre" :norma="opciones.normas?.[dato.norma]" :vigencia="form.vigencia" /></ui-button-group>
            </template>
        </ui-panel>`,
};

export const AportesGenerales = {
    components: { BotonNorma, CampoTercero },
    props,
    data: () => ({ TERCEROS, api }),
    computed: {
        leidos() {
            return Object.entries(TERCEROS).map(([campo, nombre]) => ({ label: nombre, value: this.form[campo] ? `${this.form[campo].code} ${this.form[campo].name}` : "", wide: true }));
        },
    },
    template: `
        <ui-panel title="A quién se pagan los aportes">
            <template #actions>
                <boton-norma etiqueta="Norma de ARL" :norma="opciones.normas?.arl" :vigencia="form.vigencia" />
                <boton-norma etiqueta="Norma de parafiscales" :norma="opciones.normas?.parafiscales" :vigencia="form.vigencia" />
            </template>
            <ui-form-grid v-if="editable" :columns="1">
                <campo-tercero v-for="(nombre, campo) in TERCEROS" :key="campo" v-model="form[campo]" :api="api" :label="nombre" required :error="errores[campo]" />
            </ui-form-grid>
            <ui-details v-else :items="leidos" />
        </ui-panel>`,
};
