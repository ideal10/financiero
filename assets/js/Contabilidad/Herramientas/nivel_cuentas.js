/**
 * Contabilidad > Herramientas > Nivel de cuentas (docs/es/contabilidad/nivel-cuentas.md).
 *
 * A level is added at the end, only the last one can be removed, the positions
 * add up the digits and saving replaces them all.
 */
import { alert, can, confirm, mountScreen, server, toast, useUnsavedChanges } from "../../stylebook/index.js";

const { computed, nextTick, onMounted, reactive, ref } = Vue;

const api = server("Contabilidad/Herramientas/NivelCuentas");

const isEditable = can("save");

const COLUMNAS = [
    { key: "nivel", label: "Nivel", align: "center", width: "20%" },
    { key: "digits", label: "Dígitos", align: "center" },
    { key: "posicion", label: "Posición", align: "center", width: "20%" },
    ...(isEditable ? [{ key: "quitar", label: "", align: "center", width: "15%" }] : []),
];

/** A key for each row, also for those not saved yet. */
let siguienteClave = 1;

const numeroDe = ({ digits }) => parseInt(digits, 10) || 0;

const idDe = ({ key }) => `digitos-${key}`;

mountScreen({
    setup() {
        const niveles = ref([]);
        const isCargado = ref(false);
        const isGuardando = ref(false);
        const error = ref("");
        /** Whether a save was tried, so a new empty row is not marked before that. */
        const isRevisado = ref(false);
        const cambios = reactive(useUnsavedChanges(() => niveles.value.map(({ digits }) => digits)));

        /** Each one with its number and its position: its digits plus those of the levels above it. */
        const filas = computed(() => {
            let posicion = 0;
            return niveles.value.map((nivel, indice) => {
                posicion += numeroDe(nivel);
                return { key: nivel.key, nivel: indice + 1, digits: nivel.digits, posicion };
            });
        });

        /** Shows the levels as the server answered them. */
        function mostrar(guardados) {
            niveles.value = guardados.map(({ digits }) => ({ key: siguienteClave++, digits: String(digits) }));
            isRevisado.value = false;
            cambios.markSaved();
        }

        /** A new level goes at the end; its digits get the focus. */
        async function agregar() {
            const nivel = { key: siguienteClave++, digits: "" };
            niveles.value.push(nivel);
            await nextTick();
            document.getElementById(idDe(nivel))?.focus();
        }

        /** Only digits stay. What was typed goes first, or the field would keep a letter that changes nothing. */
        async function escribir(indice, texto) {
            const nivel = niveles.value[indice];
            nivel.digits = texto;
            await nextTick();
            nivel.digits = nivel.digits.replace(/\D/g, "");
        }

        async function quitar() {
            const cuantos = niveles.value.length;
            const { digits } = niveles.value.at(-1);
            if (digits === "" || await confirm({ title: `¿Quitar el nivel ${cuantos}?`, message: `Tiene ${digits} ${digits === "1" ? "dígito" : "dígitos"}. Se quita al guardar.`, tone: "danger", confirmText: "Quitar el nivel" })) {
                niveles.value.pop();
            }
        }

        async function guardar() {
            if (!isCargado.value || isGuardando.value) {
                return;
            }
            isRevisado.value = true;
            if (!niveles.value.length) {
                alert({ title: "Falta información", message: "Agregue al menos un nivel.", tone: "warning" });
                return;
            }
            if (niveles.value.some((nivel) => numeroDe(nivel) < 1)) {
                alert({ title: "Falta información", message: "Revise los niveles marcados en rojo.", tone: "warning" });
                return;
            }
            if (!cambios.isDirty) {
                alert({ title: "No hay cambios por guardar.", tone: "info" });
                return;
            }
            if (!await confirm({ title: "¿Guardar los niveles?", message: "Reemplazan a los que están guardados.", confirmText: "Guardar" }) || isGuardando.value) {
                return;
            }
            isGuardando.value = true;
            const respuesta = await api.post("guardar", { niveles: JSON.stringify(niveles.value.map(({ digits }) => digits)) });
            isGuardando.value = false;
            if (!respuesta.status) {
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
                return;
            }
            mostrar(respuesta.niveles);
            toast.success(respuesta.msg);
        }

        onMounted(async () => {
            const respuesta = await api.post("getDatos");
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            mostrar(respuesta.niveles);
            isCargado.value = true;
        });

        return {
            COLUMNAS, isEditable, isCargado, cambios, error, filas, agregar, quitar, guardar, idDe,
            titulo: `${isEditable ? "Editar" : "Ver"} Nivel de Cuentas`,
            nota: "Cada nivel agrega sus dígitos al código de la cuenta; la posición es el largo del código en ese nivel."
                + (isEditable ? " Solo se puede quitar el último nivel." : " No tiene permiso para cambiarlos."),
            vacio: `No hay niveles.${isEditable ? " Use Agregar nivel para definirlos." : ""}`,
            escribir,
            errorDe: (nivel) => (isRevisado.value && numeroDe(nivel) < 1 ? "Debe tener al menos un dígito." : ""),
        };
    },
    template: `
        <app-frame @action="guardar">
            <ui-form-page icon="list" :title="titulo" :dirty="cambios.isDirty" :note="error || nota" :note-tone="error ? 'danger' : 'warning'">
                <ui-panel v-if="isCargado" flush title="Niveles de las cuentas NICSP" :count="filas.length">
                    <template v-if="isEditable" #actions><ui-button icon="add" label="Agregar nivel" @click="agregar" /></template>
                    <ui-table bare caption="Niveles de las cuentas NICSP" row-key="key" :columns="COLUMNAS" :rows="filas" :empty="vacio">
                        <template v-if="isEditable" #cell-digits="{ row, index }"><ui-input :id="idDe(row)" :model-value="row.digits" :aria-label="'Dígitos del nivel ' + row.nivel" inputmode="numeric" maxlength="2" autocomplete="off" :error="errorDe(row)" @update:model-value="escribir(index, $event)" /></template>
                        <template #cell-quitar="{ index }"><ui-button v-if="index === filas.length - 1" variant="ghost" size="sm" icon="trash" icon-only label="Quitar el último nivel" @click="quitar" /></template>
                    </ui-table>
                </ui-panel>
            </ui-form-page>
        </app-frame>`,
});
