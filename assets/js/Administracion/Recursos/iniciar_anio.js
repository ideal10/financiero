/** Administración > Recursos > Iniciar año (docs/es/administracion/iniciar-anio.md). */
import { alert, confirm, mountScreen, page, server } from "../../stylebook/index.js";

const { computed, ref } = Vue;
const api = server("adm-iniciage");

mountScreen({
    setup() {
        const actual = ref(page.screen.actual);
        const nueva = ref("");
        const error = ref("");
        const isGuardando = ref(false);

        async function guardar() {
            if (isGuardando.value) {
                return;
            }
            error.value = nueva.value ? "" : "Seleccione la vigencia nueva.";
            if (error.value) {
                alert({ title: "No hay una vigencia nueva seleccionada.", tone: "warning" });
                return;
            }
            isGuardando.value = true;
            if (await confirm({
                title: `¿Iniciar el año ${nueva.value}?`,
                message: `${nueva.value} pasa a ser la vigencia actual de todo el sistema, en lugar de ${actual.value}.`,
                tone: "warning", confirmText: `Iniciar ${nueva.value}`,
            })) {
                const respuesta = await api.post("guardar", { actual: actual.value });
                if (respuesta.status) {
                    actual.value = respuesta.actual;
                    nueva.value = "";
                    alert({ title: respuesta.msg, tone: "success" });
                } else {
                    alert({ title: "No se inició el año", message: respuesta.msg, tone: "danger" });
                }
            }
            isGuardando.value = false;
        }

        return {
            actual, nueva, error,
            opciones: computed(() => [{ value: String(actual.value + 1), label: String(actual.value + 1) }]),
            hacer: (accion) => ({ save: guardar }[accion]?.()),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page icon="calendar" title="Iniciar año" note="Al iniciar un año, pasa a ser la vigencia actual de todo el sistema. Si no tiene parametrizados los ingresos de Tesorería, se copian los del año anterior.">
                <ui-panel title="Vigencia">
                    <ui-form-grid :columns="2">
                        <ui-input :model-value="String(actual)" label="Vigencia actual" disabled />
                        <ui-select v-model="nueva" label="Vigencia nueva" required placeholder="Seleccione" :options="opciones" :error="error" @update:model-value="error = ''" />
                    </ui-form-grid>
                </ui-panel>
            </ui-form-page>
        </app-frame>`,
});
