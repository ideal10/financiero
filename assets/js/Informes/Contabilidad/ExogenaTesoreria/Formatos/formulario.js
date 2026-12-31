/** Los datos del documento, al crear, y sus líneas, con el código de cada una. */
import { alert } from "../../../../stylebook/index.js";
import { propsFormulario } from "../../../../Parametrizacion/Nomina/comun/pantallas.js";
import { LISTA, isGenerado } from "./formato.js";
import { LineasDocumento } from "./lineas.js";

const { computed, ref, shallowRef } = Vue;

export const FormularioDocumento = {
    components: { LineasDocumento },
    props: propsFormulario,
    setup(props) {
        const generadas = shallowRef([]);
        const isGenerando = ref(false);
        /** `indice` dice cuál es su código en form.conceptos. */
        const filas = computed(() => (props.registro?.filas ?? generadas.value).map((fila, indice) => ({ ...fila, indice })));

        function ponerLineas(lineas, huella, generada) {
            generadas.value = lineas;
            Object.assign(props.form, { conceptos: lineas.map(({ concepto }) => concepto), huella, generada });
        }

        return {
            isGenerando, filas,
            vacio: computed(() => (props.registro || isGenerado(props.form) ? "El documento no tiene líneas." : "Escoja la vigencia y genere las líneas.")),
            /** Las líneas de otro año no se pueden guardar en este. */
            elegirVigencia(vigencia) {
                props.form.vigencia = vigencia;
                if (props.form.generada !== "" && !isGenerado(props.form)) {
                    ponerLineas([], "", "");
                }
            },
            async generar() {
                const { vigencia } = props.form;
                if (isGenerando.value) {
                    return;
                }
                if (vigencia === "") {
                    alert({ title: "Escoja la vigencia.", tone: "warning" });
                    return;
                }
                isGenerando.value = true;
                const respuesta = await LISTA.api.post("generar", { vigencia });
                isGenerando.value = false;
                if (!respuesta.status) {
                    alert({ title: "No se generaron las líneas", message: respuesta.msg, tone: "danger" });
                } else if (vigencia === props.form.vigencia) {
                    ponerLineas(respuesta.filas, respuesta.huella, vigencia);
                }
            },
        };
    },
    template: `
        <ui-panel v-if="!registro" title="Documento">
            <ui-form-row>
                <ui-date-input v-model="form.fecha" label="Fecha" required :error="errores.fecha" />
                <ui-input v-model="form.descripcion" class="ui-span-3" label="Concepto" required maxlength="100" autocomplete="off" :error="errores.descripcion" />
                <ui-select label="Vigencia" required placeholder="Seleccione" :options="opciones.vigencias ?? []" :model-value="form.vigencia" :error="errores.vigencia" @update:model-value="elegirVigencia" />
                <ui-button variant="primary" label="Generar" :loading="isGenerando" @click="generar" />
            </ui-form-row>
        </ui-panel>
        <lineas-documento :filas="filas" :conceptos="form.conceptos" :codigos="opciones.codigos ?? []" :editable="editable" :loading="isGenerando" :empty="vacio" :error="errores.lineas" />`,
};
