/** Parametrización > Nómina > Variables generales: Ver, y Editar para quien tiene permiso (docs/es/gestion-humana/variables-generales.md). */
import { alert, can, mountScreen, page, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { useGuardar } from "../comun/guardar.js";
import { AportesGenerales, FormularioGenerales } from "./formulario.js";
import { GENERALES, api, formularioDesdeServidor, formularioVacio } from "./generales.js";

const { computed, onMounted, reactive, ref } = Vue;

const isEditable = can("save");

mountScreen({
    components: { AportesGenerales, FormularioGenerales },
    setup() {
        const form = reactive(formularioVacio());
        const opciones = ref({});
        const vigencias = ref([]);
        /** La vigencia como está guardada; null hasta que se lee. */
        const vigencia = ref(null);
        const error = ref("");
        const cambios = reactive(useUnsavedChanges(() => form));
        const { errores, guardar } = useGuardar(form, GENERALES);

        async function cargar() {
            const respuesta = await api.post("getDatos", { id: page.screen.id });
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            const { registro } = respuesta.data;
            opciones.value = respuesta.data.opciones;
            vigencias.value = respuesta.data.vigencias;
            Object.assign(form, formularioDesdeServidor(registro));
            vigencia.value = registro.vigencia;
            cambios.markSaved();
        }

        async function irA(numero) {
            const otra = vigencias.value.find((una) => una.vigencia === numero);
            if (!otra) {
                alert({ title: `No hay variables generales de ${numero}.`, tone: "warning" });
            } else if (await cambios.canDiscard()) {
                cambios.leaveTo(api.urlOf(`ver/${otra.id}`));
            }
        }

        const vecina = (paso) => computed(() => vigencias.value[vigencias.value.findIndex(({ id }) => id === page.screen.id) + paso]?.vigencia ?? null);

        onMounted(cargar);

        return {
            form, opciones, vigencia, cambios, error, errores, irA, isEditable,
            anterior: vecina(-1),
            siguiente: vecina(1),
            nota: computed(() => error.value || (isEditable
                ? "Lo que guarde se usa en las liquidaciones nuevas; las guardadas no cambian. El botón Norma dice de dónde sale cada valor."
                : "Solo puede consultar las variables. El botón Norma dice de dónde sale cada valor.")),
            async editar() {
                if (!cambios.isDirty) {
                    toast.info("No hay cambios para guardar.");
                    return;
                }
                const respuesta = await guardar(page.screen.id);
                if (respuesta) {
                    await cargar();
                    toast.success(respuesta.msg);
                }
            },
        };
    },
    template: `
        <app-frame @action="editar">
            <ui-form-page :title="(isEditable ? 'Editar' : 'Ver') + ' variables generales'" icon="calendar" :dirty="cambios.isDirty" label="Vigencia" :number="vigencia" :previous="anterior" :next="siguiente" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <formulario-generales v-if="vigencia" :form="form" :opciones="opciones" :errores="errores" :editable="isEditable" />
                <template v-if="vigencia" #aside><aportes-generales :form="form" :opciones="opciones" :errores="errores" :editable="isEditable" /></template>
            </ui-form-page>
        </app-frame>`,
});
