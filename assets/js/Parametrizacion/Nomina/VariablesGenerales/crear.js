/** Parametrización > Nómina > Variables generales: Crear (docs/es/gestion-humana/variables-generales.md). */
import { alert, mountScreen, useUnsavedChanges } from "../../../stylebook/index.js";
import { AportesGenerales, FormularioGenerales } from "./formulario.js";
import { api, formularioVacio, useGuardar } from "./generales.js";

const { onMounted, reactive, ref } = Vue;

mountScreen({
    components: { AportesGenerales, FormularioGenerales },
    setup() {
        const form = reactive(formularioVacio());
        const opciones = ref({});
        const cambios = reactive(useUnsavedChanges(() => form));
        const { errores, guardar } = useGuardar(form);
        cambios.markSaved();

        onMounted(async () => {
            const respuesta = await api.post("getDatosIniciales");
            if (respuesta.status) {
                opciones.value = respuesta.opciones;
            } else {
                alert({ title: respuesta.msg, tone: "danger" });
            }
        });

        return {
            form, opciones, cambios, errores,
            async crear() {
                const respuesta = await guardar(0);
                if (respuesta) {
                    await alert({ title: "Vigencia creada", message: respuesta.msg, tone: "success" });
                    cambios.leaveTo(api.urlOf(`ver/${respuesta.id}`));
                }
            },
        };
    },
    template: `
        <app-frame @action="crear">
            <ui-form-page title="Crear variables generales" icon="calendar" :dirty="cambios.isDirty" note="Cree una por cada año, cuando el Gobierno fije los valores. El botón Norma dice de dónde sale cada uno. Los campos con * son obligatorios.">
                <formulario-generales :form="form" :opciones="opciones" :errores="errores" editable />
                <template #aside><aportes-generales :form="form" :opciones="opciones" :errores="errores" editable /></template>
            </ui-form-page>
        </app-frame>`,
});
