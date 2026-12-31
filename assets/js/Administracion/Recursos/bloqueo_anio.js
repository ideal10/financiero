/**
 * Administración > Recursos > Bloqueo año (docs/es/administracion/bloqueo-anio.md):
 * the years, whether each is locked, and the windows that add one and lock or
 * unlock it, with an optional reason for Auditoría.
 */
import { alert, mountScreen, page, server, toast } from "../../stylebook/index.js";

const { computed, reactive, ref } = Vue;
const { modifica, agregando, motivo: LARGO_MOTIVO } = page.screen;
const api = server("adm-bloqueoanio");

const COLUMNAS = [
    { key: "anio", label: "Año" },
    { key: "estado", label: "Estado", align: "center", fit: true },
    ...(modifica ? [{ key: "accion", label: "Acción", align: "center", fit: true }] : []),
];

mountScreen({
    setup() {
        const anios = ref([]);
        const disponibles = ref([]);
        const isBuscando = ref(true);
        const isGuardando = ref(false);
        const ventana = reactive({ isAbierta: false, anio: "" });
        const cambio = reactive({ isAbierta: false, anio: "", bloqueado: false, motivo: "" });

        function mostrar(respuesta) {
            anios.value = respuesta.anios;
            disponibles.value = respuesta.disponibles;
        }

        /** Saves and shows how the years are now. */
        async function guardar(ruta, datos) {
            if (isGuardando.value) {
                return false;
            }
            isGuardando.value = true;
            const respuesta = await api.post(ruta, datos);
            isGuardando.value = false;
            if (!respuesta.status) {
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                return false;
            }
            mostrar(respuesta);
            toast.success(respuesta.msg);
            return true;
        }

        function abrirVentana() {
            if (disponibles.value.length) {
                Object.assign(ventana, { isAbierta: true, anio: String(disponibles.value[0]) });
            } else {
                alert({ title: "No hay más años para agregar.", tone: "warning" });
            }
        }

        async function cargar() {
            const respuesta = await api.post("datos", {}, { quiet: true });
            isBuscando.value = false;
            if (!respuesta.status) {
                alert({ title: respuesta.msg, tone: "danger" });
                return;
            }
            mostrar(respuesta);
            if (agregando) {
                abrirVentana();
            }
        }
        cargar();

        return {
            COLUMNAS, LARGO_MOTIVO, anios, isBuscando, isGuardando, ventana, cambio,
            verbo: computed(() => (cambio.bloqueado ? "Desbloquear" : "Bloquear")),
            opciones: computed(() => disponibles.value.map((anio) => ({ value: String(anio), label: String(anio) }))),
            estadoDe: (isBloqueado) => (isBloqueado ? { label: "Bloqueado", tone: "danger" } : { label: "Desbloqueado", tone: "success" }),
            hacer: (accion) => ({ new: abrirVentana }[accion]?.()),
            preguntar: ({ anio, bloqueado }) => Object.assign(cambio, { isAbierta: true, anio, bloqueado, motivo: "" }),
            async cambiar() {
                if (await guardar("cambiar", { anio: cambio.anio, bloqueado: cambio.bloqueado ? "N" : "S", motivo: cambio.motivo })) {
                    cambio.isAbierta = false;
                }
            },
            async agregar() {
                if (await guardar("guardar", { anio: ventana.anio })) {
                    ventana.isAbierta = false;
                }
            },
        };
    },
    template: `
        <app-frame @action="hacer">
            <div class="ui-page">
                <ui-page-title icon="lock" title="Bloqueo de años" />
                <ui-alert tone="warning" hint message="En un año bloqueado los módulos no permiten trabajar." />
                <ui-panel flush title="Años" :count="anios.length">
                    <ui-table bare caption="Años" row-key="anio" :columns="COLUMNAS" :rows="anios" :loading="isBuscando" empty="No hay años.">
                        <template #cell-estado="{ row }"><ui-status v-bind="estadoDe(row.bloqueado)" /></template>
                        <template #cell-accion="{ row }"><ui-button size="sm" :icon="row.bloqueado ? 'check' : 'lock'" :label="row.bloqueado ? 'Desbloquear' : 'Bloquear'" :aria-label="(row.bloqueado ? 'Desbloquear ' : 'Bloquear ') + row.anio" :disabled="isGuardando" @click="preguntar(row)" /></template>
                    </ui-table>
                </ui-panel>
            </div>
            <ui-modal v-model="cambio.isAbierta" size="sm" :title="'¿' + verbo + ' el año ' + cambio.anio + '?'">
                <ui-alert tone="warning" :message="cambio.bloqueado ? 'Los módulos vuelven a permitir trabajar en él.' : 'Los módulos dejan de permitir trabajar en él.'" />
                <ui-textarea v-model="cambio.motivo" label="Motivo (opcional)" rows="2" :max="LARGO_MOTIVO" :maxlength="LARGO_MOTIVO" hint="Queda en Auditoría." />
                <template #footer>
                    <ui-button label="Cancelar" @click="cambio.isAbierta = false" />
                    <ui-button variant="primary" :label="verbo + ' ' + cambio.anio" :disabled="isGuardando" @click="cambiar" />
                </template>
            </ui-modal>
            <ui-modal v-model="ventana.isAbierta" size="sm" title="Agregar año">
                <ui-select v-model="ventana.anio" label="Año" required :options="opciones" hint="Queda bloqueado hasta que lo desbloquee." />
                <template #footer>
                    <ui-button label="Cancelar" @click="ventana.isAbierta = false" />
                    <ui-button variant="primary" :label="'Agregar ' + ventana.anio" :disabled="isGuardando" @click="agregar" />
                </template>
            </ui-modal>
        </app-frame>`,
});
