/**
 * Almacén > Plan anual de adquisiciones > Catálogo: Ver
 * (docs/es/almacen/plan-adquisiciones.md). While nothing uses the entry,
 * whoever may write changes it, with a reason, and annuls it here.
 */
import { alert, can, confirm, mountScreen, openDocument, page, toast, useUnsavedChanges } from "../../../stylebook/index.js";
import { CodigosPaa } from "./codigos_paa.js";
import { DatosPaa } from "./datos_paa.js";
import { FormularioPaa } from "./formulario_paa.js";
import { guardarPaa } from "./guardar.js";
import { api, avisoFaltantes, catalogosDesdeServidor, catalogosVacios, errorDe, estadoDe, faltantesDe, formularioDesdeServidor, formularioVacio, soloFaltantes } from "./paa.js";

const { computed, onMounted, reactive, ref } = Vue;

const COLUMNAS_CERTIFICADOS = [
    { key: "number", label: "Número", align: "center" },
    { key: "date", label: "Fecha", format: "date", align: "center" },
    { key: "value", label: "Valor solicitado", format: "money" },
];

mountScreen({
    components: { CodigosPaa, DatosPaa, FormularioPaa },
    setup() {
        /** The entry as it is saved; null until it is read. */
        const paa = ref(null);
        const uso = ref({ certificates: [], requests: [] });
        const vecinos = ref({ previous: null, next: null });
        const bloqueo = ref("");
        const error = ref("");
        const isEditable = ref(false);
        const catalogos = ref(catalogosVacios());
        const form = reactive(formularioVacio());
        const motivo = ref("");
        const cambios = reactive(useUnsavedChanges(() => form));
        const isRevisado = ref(false);
        const isOcupado = ref(false);

        const faltantes = computed(() => ({ ...soloFaltantes({ motivo: ["el motivo de la edición", !motivo.value.trim()] }), ...faltantesDe(form) }));
        const senalados = computed(() => (isRevisado.value ? faltantes.value : {}));

        /** What can be done here, or why it is only read. */
        const nota = computed(() => {
            if (!paa.value) {
                return error.value;
            }
            if (isEditable.value) {
                return "Nada usa este PAA todavía: puede modificarlo, escribiendo el motivo, o anularlo.";
            }
            const salida = uso.value.certificates.length || uso.value.requests.length
                ? "Para modificarlo, haga una solicitud de modificación en Solicitudes."
                : "Solo puede consultarlo e imprimir su constancia.";
            return `${bloqueo.value} ${salida}`.trim();
        });

        async function guardar() {
            if (isOcupado.value || !isEditable.value) {
                return;
            }
            if (!cambios.isDirty) {
                toast.info("No hay cambios para guardar.");
                return;
            }
            isRevisado.value = true;
            if (Object.keys(faltantes.value).length) {
                alert({ title: "No se puede guardar todavía", message: avisoFaltantes(faltantes.value), tone: "warning" });
                return;
            }
            if (!await confirm({ title: "¿Guardar los cambios?", message: `Se actualizará el PAA ${paa.value.number}. El motivo queda en la auditoría.`, confirmText: "Guardar" })) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await guardarPaa(form, { id: paa.value.id, edit_reason: motivo.value });
            isOcupado.value = false;
            if (respuesta) {
                cambios.leaveTo(api.urlOf(`ver/${respuesta.id}`));
            }
        }

        async function anular() {
            const { id, number } = paa.value ?? {};
            if (isOcupado.value || !id || !await cambios.canDiscard()
                || !await confirm({ title: `¿Anular el PAA ${number}?`, message: "No se puede deshacer. Se podrá consultar entre los anulados.", tone: "danger", confirmText: "Anular el PAA" })) {
                return;
            }
            isOcupado.value = true;
            const respuesta = await api.post("anular", { id });
            isOcupado.value = false;
            if (!respuesta.status) {
                alert({ title: "No se anuló", message: respuesta.msg, tone: "danger" });
                return;
            }
            await alert({ title: "PAA anulado", message: respuesta.msg, tone: "success" });
            cambios.leaveTo(api.urlOf(`ver/${id}`));
        }

        async function imprimir() {
            if (paa.value && (!cambios.isDirty || await confirm({ title: "Hay cambios sin guardar", message: "La constancia sale con los datos guardados.", confirmText: "Imprimir constancia" }))) {
                openDocument(api.urlOf("constancia"), { id: paa.value.id });
            }
        }

        /** A full load, so the toolbar has only the actions that entry takes. */
        async function irA(numero) {
            if (!await cambios.canDiscard()) {
                return;
            }
            const respuesta = await api.post("numero", { vigencia: paa.value.year, numero });
            if (respuesta.status) {
                cambios.leaveTo(api.urlOf(`ver/${respuesta.id}`));
            } else {
                alert({ title: respuesta.msg, tone: "warning" });
            }
        }

        const acciones = { save: guardar, void: anular, pdf: imprimir };

        onMounted(async () => {
            const respuesta = await api.post("datos", { id: page.screen.id });
            if (!respuesta.status) {
                error.value = respuesta.msg;
                return;
            }
            isEditable.value = can("save") && respuesta.puede_cambiar;
            if (isEditable.value) {
                catalogos.value = catalogosDesdeServidor(respuesta);
                Object.assign(form, formularioDesdeServidor(respuesta.paa));
                cambios.markSaved();
            }
            uso.value = respuesta.uso;
            vecinos.value = respuesta.vecinos;
            bloqueo.value = respuesta.motivo;
            paa.value = respuesta.paa;
        });

        return {
            COLUMNAS_CERTIFICADOS, api, paa, uso, vecinos, isEditable, catalogos, form, motivo, cambios, senalados, nota, error, errorDe, irA,
            hacer: (accion) => acciones[accion](),
            titulo: computed(() => `${isEditable.value ? "Editar" : "Ver"} PAA`),
            numero: computed(() => (paa.value ? Number(paa.value.number) : null)),
            estado: computed(() => (paa.value ? estadoDe(paa.value) : null)),
            ficha: computed(() => (paa.value ? [{ label: "Vigencia", value: paa.value.year }] : [])),
            enTramite: computed(() => uso.value.requests.map(({ number }) => number).join(", ")),
        };
    },
    template: `
        <app-frame @action="hacer">
            <ui-form-page :title="titulo" icon="list" :dirty="cambios.isDirty" label="PAA" :number="numero" :previous="vecinos.previous" :next="vecinos.next" :status="estado" :data="ficha" :note="nota" :note-tone="error ? 'danger' : 'warning'" @go="irA">
                <template v-if="paa && isEditable">
                    <ui-panel title="Motivo de la edición">
                        <ui-textarea v-model="motivo" label="¿Por qué se modifica este PAA?" required rows="2" :max="300" maxlength="300" hint="Obligatorio para guardar los cambios. Queda en la auditoría." :error="errorDe(senalados, 'motivo')" />
                    </ui-panel>
                    <formulario-paa :form="form" :catalogos="catalogos" :faltantes="senalados" />
                </template>
                <template v-else-if="paa">
                    <ui-panel title="Datos registrados"><datos-paa :paa="paa" /></ui-panel>
                    <ui-panel v-if="uso.requests.length" title="Solicitudes en trámite" :count="uso.requests.length">Números {{ enTramite }}.</ui-panel>
                    <ui-panel v-if="uso.certificates.length" title="Certificados" :count="uso.certificates.length"><ui-table :columns="COLUMNAS_CERTIFICADOS" :rows="uso.certificates" /></ui-panel>
                </template>
                <template v-if="paa" #aside><codigos-paa :codigos="isEditable ? form.codes : paa.codes" :api="api" :editable="isEditable" :error="errorDe(senalados, 'codes')" /></template>
            </ui-form-page>
        </app-frame>`,
});
