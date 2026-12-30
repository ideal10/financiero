/** Almacén > Plan anual de adquisiciones > Catálogo: Crear (docs/es/almacen/plan-adquisiciones.md). */
import { alert, confirm, mountScreen, useUnsavedChanges } from "../../../stylebook/index.js";
import { CodigosPaa } from "./codigos_paa.js";
import { FormularioPaa } from "./formulario_paa.js";
import { guardarPaa } from "./guardar.js";
import { api, avisoFaltantes, catalogosDesdeServidor, catalogosVacios, errorDe, faltantesDe, formularioVacio, soloFaltantes } from "./paa.js";

const { computed, onMounted, reactive, ref } = Vue;

mountScreen({
    components: { CodigosPaa, FormularioPaa },
    setup() {
        const form = reactive(formularioVacio());
        const vigencia = ref("");
        const vigencias = ref([]);
        const catalogos = ref(catalogosVacios());
        const cambios = reactive(useUnsavedChanges(() => [vigencia.value, form]));
        const isRevisado = ref(false);
        const isOcupado = ref(false);

        const faltantes = computed(() => ({ ...soloFaltantes({ vigencia: ["la vigencia", !vigencia.value] }), ...faltantesDe(form) }));
        const senalados = computed(() => (isRevisado.value ? faltantes.value : {}));

        async function guardar() {
            if (isOcupado.value) {
                return;
            }
            isRevisado.value = true;
            if (Object.keys(faltantes.value).length) {
                alert({ title: "No se puede guardar todavía", message: avisoFaltantes(faltantes.value), tone: "warning" });
                return;
            }
            if (!await confirm({ title: `¿Crear el PAA en la vigencia ${vigencia.value}?`, message: "El número se asigna al guardar.", confirmText: "Guardar" })) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await guardarPaa(form, { vigencia: vigencia.value });
            isOcupado.value = false;
            if (respuesta) {
                cambios.leaveTo(api.urlOf(`ver/${respuesta.id}`));
            }
        }

        onMounted(async () => {
            const respuesta = await api.post("datos-iniciales");
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            const actual = respuesta.fecha.slice(0, 4);
            catalogos.value = catalogosDesdeServidor(respuesta);
            vigencias.value = respuesta.vigencias;
            vigencia.value = respuesta.vigencias.includes(actual) ? actual : "";
            form.registered_on = respuesta.fecha;
            cambios.markSaved();
        });

        return { api, form, vigencia, vigencias, catalogos, cambios, senalados, errorDe, guardar };
    },
    template: `
        <app-frame @action="guardar">
            <ui-form-page title="Crear PAA" icon="list" :dirty="cambios.isDirty" note="Complete los campos con * y agregue por lo menos un código UNSPSC. El número se asigna al guardar.">
                <formulario-paa :form="form" :catalogos="catalogos" :faltantes="senalados">
                    <ui-select v-model="vigencia" class="ui-span-full" label="Vigencia" placeholder="Seleccione" required :options="vigencias" :error="errorDe(senalados, 'vigencia')" />
                </formulario-paa>
                <template #aside><codigos-paa :codigos="form.codes" :api="api" editable :error="errorDe(senalados, 'codes')" /></template>
            </ui-form-page>
        </app-frame>`,
});
