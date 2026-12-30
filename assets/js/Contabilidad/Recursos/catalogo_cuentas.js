/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Crear and Ver
 * (docs/es/contabilidad/catalogo-cuentas.md).
 *
 * The server checks the account again when saving; the check on the number
 * only fills the nature and the type and warns early.
 */
import { alert, can, confirm, mountScreen, page, toast, useUnsavedChanges } from "../../stylebook/index.js";
import { URL_BUSCAR, api, estadoDe, urlDeCuenta } from "./catalogo_cuentas_comun.js";

const { computed, onMounted, reactive, ref, watchEffect } = Vue;

/** The actions of cambioEstado. */
const ANULAR = "0";
const ELIMINAR = "1";

const NATURALEZAS = { DEBITO: "Débito", CREDITO: "Crédito" };
const nombreNaturaleza = (naturaleza) => NATURALEZAS[naturaleza] ?? naturaleza;

const isNueva = page.screen.cuenta === undefined;

/** Anular and Eliminar are in the toolbar only while the account can have them. */
const todas = [...page.actions];
page.actions = reactive([...todas]);

mountScreen({
    setup() {
        const cuenta = reactive({ numero: page.screen.cuenta ?? "", descripcion: "", naturaleza: "", /** Mayor or Auxiliar: the number gives it. */ tipo: "" });
        /** The account as loaded or last saved (Ver only). */
        const guardada = ref(null);
        const error = ref("");
        const errorNumero = ref("");
        const isGuardando = ref(false);
        /** The check of the number under way, so Guardar waits for it. */
        let revision = null;
        let turno = 0;

        /** Crear: something was typed; Ver: the description or the nature are not the saved ones. */
        const cambios = reactive(useUnsavedChanges(() => (isNueva
            ? [cuenta.numero.trim(), cuenta.descripcion.trim()]
            : [cuenta.descripcion, cuenta.naturaleza])));

        const isAuxiliar = computed(() => guardada.value !== null && cuenta.tipo === "Auxiliar");
        const requisitos = computed(() => [
            ...(isNueva ? [{ label: "Número de cuenta válido", done: cuenta.tipo !== "" }] : []),
            { label: "Descripción", done: cuenta.descripcion.trim() !== "" },
            { label: "Naturaleza", done: cuenta.naturaleza in NATURALEZAS },
        ]);

        watchEffect(() => {
            const visible = { void: isAuxiliar.value && guardada.value.estado === "S", delete: isAuxiliar.value };
            page.actions.splice(0, Infinity, ...todas.filter(({ key }) => visible[key] ?? true));
        });

        function marcarGuardada(estado) {
            guardada.value = { descripcion: cuenta.descripcion, naturaleza: cuenta.naturaleza, estado };
            cambios.markSaved();
        }

        async function abrir() {
            const respuesta = await api.post("getInitialView", { cuenta: cuenta.numero });
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            const { nombre: descripcion, naturaleza, tipo, estado } = respuesta.data;
            Object.assign(cuenta, { descripcion, naturaleza, tipo });
            marcarGuardada(estado);
        }

        /** Another number: what the previous one gave no longer counts, nor does its answer if it is still coming. */
        function olvidarRevision() {
            turno++;
            revision = null;
            cuenta.tipo = "";
            errorNumero.value = "";
        }

        function revisarNumero() {
            cuenta.numero = cuenta.numero.trim();
            olvidarRevision();
            cuenta.naturaleza = "";
            if (cuenta.numero !== "") {
                revision = pedirRevision();
            }
        }

        async function pedirRevision() {
            const mio = turno;
            const respuesta = await api.post("validaCuenta", { cuenta: cuenta.numero }, { quiet: true });
            if (mio !== turno) {
                return;
            }
            if (respuesta.status) {
                cuenta.naturaleza = respuesta.nature;
                cuenta.tipo = respuesta.type;
            } else {
                errorNumero.value = respuesta.msg;
            }
        }

        /** Crear saves a new account and opens it; Ver saves the changes and stays. */
        async function guardar() {
            await revision;
            if (isGuardando.value || (!isNueva && guardada.value === null)) {
                return;
            }
            const faltan = requisitos.value.filter(({ done }) => !done).map(({ label }) => label);
            if (faltan.length) {
                alert({ title: "Falta información", message: `Falta: ${faltan.join(", ")}.`, tone: "warning" });
                return;
            }
            if (!(await confirm({ title: isNueva ? "¿Guardar la cuenta?" : "¿Guardar los cambios?", message: `Cuenta ${cuenta.numero}.`, confirmText: "Guardar" })) || isGuardando.value) {
                return;
            }

            isGuardando.value = true;
            const { numero, descripcion, naturaleza } = cuenta;
            const respuesta = await api.post(isNueva ? "save" : "update", { cuenta: numero, descripcion, naturaleza });
            isGuardando.value = false;
            if (!respuesta.status) {
                alert({ title: "No se guardó", message: respuesta.msg, tone: "danger" });
            } else if (isNueva) {
                await alert({ title: "Cuenta guardada", message: respuesta.msg, tone: "success" });
                cambios.leaveTo(urlDeCuenta(respuesta.cuenta));
            } else {
                cuenta.descripcion = cuenta.descripcion.trim().replace(/\s+/g, " ");
                marcarGuardada(guardada.value.estado);
                toast.success(respuesta.msg);
            }
        }

        /** Asks and does it; whether it was done. */
        async function cambiarEstado(accion, title, texto, confirmText) {
            const message = `Cuenta ${cuenta.numero} - ${guardada.value.descripcion}. ${texto}`;
            if (isGuardando.value || !(await confirm({ title, message, tone: "danger", confirmText }))) {
                return false;
            }
            isGuardando.value = true;
            const respuesta = await api.post("cambioEstado", { cuenta: cuenta.numero, tipo: accion });
            isGuardando.value = false;
            if (!respuesta.status) {
                alert({ title: accion === ANULAR ? "No se anuló" : "No se eliminó", message: respuesta.msg, tone: "warning" });
            }
            return respuesta.status;
        }

        /** The account stays, inactive; what is being edited is not lost. */
        async function anular() {
            if (await cambiarEstado(ANULAR, "¿Anular la cuenta?", "Queda en el catálogo, inactiva.", "Anular la cuenta")) {
                guardada.value.estado = "N";
                toast.success("Cuenta anulada.");
            }
        }

        async function eliminar() {
            if (await cambiarEstado(ELIMINAR, "¿Eliminar la cuenta?", "Solo se elimina si nunca se ha usado; no se puede deshacer.", "Eliminar la cuenta")) {
                await alert({ title: "Cuenta eliminada.", tone: "success" });
                cambios.leaveTo(URL_BUSCAR);
            }
        }

        const acciones = { save: guardar, void: anular, delete: eliminar };
        const isEditable = isNueva || can("save");

        onMounted(() => {
            if (isNueva) {
                cambios.markSaved();
            } else {
                abrir();
            }
        });

        return {
            NATURALEZAS: Object.entries(NATURALEZAS).map(([value, label]) => ({ value, label })),
            isNueva, cuenta, cambios, error, errorNumero, isGuardando, requisitos, olvidarRevision, revisarNumero, guardar,
            hacer: (accion) => acciones[accion](),
            titulo: `${isNueva ? "Crear" : isEditable ? "Editar" : "Ver"} Cuenta NICSP`,
            isFormulario: computed(() => isEditable && (isNueva || guardada.value !== null)),
            nota: computed(() => {
                if (isNueva) {
                    return "El número da el tipo de la cuenta y propone su naturaleza. Antes debe existir la cuenta del nivel de arriba. Los campos con (*) son obligatorios.";
                }
                if (error.value || guardada.value === null) {
                    return error.value;
                }
                return isEditable ? "Puede cambiar la descripción y la naturaleza. El número y el tipo no cambian." : "No tiene permiso para cambiar los datos de la cuenta.";
            }),
            estado: computed(() => (guardada.value ? estadoDe(guardada.value.estado) : null)),
            ficha: computed(() => (guardada.value ? [
                { label: "Número", value: cuenta.numero },
                { label: "Tipo", value: cuenta.tipo },
                { label: "Naturaleza", value: nombreNaturaleza(guardada.value.naturaleza) },
                { label: "Descripción", value: guardada.value.descripcion },
            ] : [])),
            resumen: computed(() => [
                { label: "Número", value: cuenta.numero },
                { label: "Tipo", value: cuenta.tipo },
                { label: "Naturaleza", value: nombreNaturaleza(cuenta.naturaleza) },
                { label: "Descripción", value: cuenta.descripcion, wide: true },
            ]),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page icon="book" :title="titulo" :dirty="cambios.isDirty" :status="estado" :data="ficha" :note="nota" :note-tone="error ? 'danger' : 'warning'">
                <ui-panel v-if="isFormulario" title="Datos de la cuenta">
                    <template v-if="isNueva">
                        <ui-step-title number="1" title="Qué número tiene" />
                        <ui-form-grid>
                            <ui-input v-model="cuenta.numero" label="Número de cuenta" required inputmode="numeric" autocomplete="off" placeholder="Solo dígitos" :error="errorNumero"
                                :hint="cuenta.tipo ? 'Es una cuenta de tipo ' + cuenta.tipo + '.' : ''" @update:model-value="olvidarRevision" @change="revisarNumero" />
                        </ui-form-grid>
                        <ui-step-title number="2" title="Cómo se llama y qué naturaleza tiene" />
                    </template>
                    <ui-form-grid>
                        <ui-input v-model="cuenta.descripcion" class="ui-span-full" label="Descripción" required maxlength="400" autocomplete="off" />
                        <ui-segmented v-model="cuenta.naturaleza" label="Naturaleza" required :options="NATURALEZAS" />
                    </ui-form-grid>
                </ui-panel>
                <template #aside>
                    <ui-panel v-if="isFormulario" title="Resumen">
                        <ui-details :items="resumen" />
                        <ui-checklist aria-label="Lo que hace falta para guardar" :items="requisitos" />
                        <template #footer><ui-button block variant="primary" icon="save" :loading="isGuardando" :disabled="!cambios.isDirty" @click="guardar">{{ isNueva ? "Guardar cuenta" : "Guardar cambios" }}</ui-button></template>
                    </ui-panel>
                </template>
            </ui-form-page>
        </app-frame>`,
});
